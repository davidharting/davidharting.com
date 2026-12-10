<?php

namespace App\Console\Commands\Lint;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Process;
use RuntimeException;

/**
 * Lists the comments a branch adds to PHP and Blade files, compared with its merge base.
 *
 * A dev-loop lint for the comment-free phase of development; see "Comments" in CLAUDE.md. CI doesn't run it,
 * because the docs pass's comments have to merge.
 */
class NewComments extends Command
{
    /** The longest comment preview the report prints, in characters, ellipsis included. */
    private const int PREVIEW_LENGTH = 80;

    /** Matches the docblock tags that carry a type rather than prose, capturing the tag name and what follows it. */
    private const string TYPE_TAG = '/^@(var|param|return|throws|use|extends|implements|mixin|method|property(?:-read|-write)?|template(?:-covariant|-contravariant)?|(?:phpstan|psalm)-[\w-]+)(?:\s+(.*))?$/';

    /** Exit status when git fails or a changed file can't be read, apart from finding comments. */
    private const int ERROR = 2;

    /**
     * @var string
     */
    protected $signature = 'lint:new-comments
        {--base=origin/main : The branch to compare against, from its merge base with HEAD}';

    /**
     * @var string
     */
    protected $description = 'List the comments this branch adds to PHP and Blade files';

    /** The repository root the current directory belongs to, where git reports paths from. */
    private string $repository;

    /** Lists the new comments and returns 1 when there are any, 0 when there are none. */
    public function handle(): int
    {
        $base = (string) $this->option('base');

        try {
            $this->repository = trim($this->git(['rev-parse', '--show-toplevel'], (string) getcwd()));
            $newComments = $this->newCommentsSince(trim($this->git(['merge-base', $base, 'HEAD'])));
        } catch (RuntimeException $exception) {
            $this->error($exception->getMessage());

            return self::ERROR;
        }

        if ($newComments === []) {
            $this->line("No new comments since {$base}.");

            return self::SUCCESS;
        }

        $this->line('This branch adds '.count($newComments)." comment(s) since {$base}:");
        $this->newLine();
        foreach ($newComments as $comment) {
            $this->line(sprintf('%s:%d  %s', $comment['path'], $comment['line'], $this->preview($comment['text'])));
        }
        $this->newLine();
        $this->line('Comments are forbidden until the docs pass. Make the code say it instead: a clearer name,');
        $this->line('a smaller function, a named constant. Type-only docblocks (@var, @param, @return...) are allowed.');

        return self::FAILURE;
    }

    /**
     * @return list<array{path: string, line: int, text: string}>
     */
    private function newCommentsSince(string $mergeBase): array
    {
        $commentsOnBase = [];
        foreach ($this->changedFiles($mergeBase, ['--diff-filter=a']) as $path) {
            array_push($commentsOnBase, ...$this->comments($path, $this->git(['show', "{$mergeBase}:{$path}"])));
        }

        $commentsNow = [];
        foreach ([...$this->changedFiles($mergeBase, ['--diff-filter=d']), ...$this->untrackedFiles()] as $path) {
            $source = @file_get_contents("{$this->repository}/{$path}");
            if ($source === false) {
                throw new RuntimeException("Could not read {$path}");
            }
            foreach ($this->comments($path, $source) as $comment) {
                $commentsNow[] = ['path' => $path, ...$comment];
            }
        }

        return $this->addedComments($commentsOnBase, $commentsNow);
    }

    /**
     * Runs git in the repository, or in the given directory, and returns its standard output.
     *
     * @param  list<string>  $arguments
     *
     * @throws RuntimeException when git fails.
     */
    private function git(array $arguments, ?string $directory = null): string
    {
        $result = Process::path($directory ?? $this->repository)->run(['git', ...$arguments]);

        if ($result->failed()) {
            throw new RuntimeException('git '.implode(' ', $arguments).' failed: '.trim($result->errorOutput()));
        }

        return $result->output();
    }

    /**
     * Lists the PHP and Blade files that differ between the merge base and the working tree.
     *
     * Pass `--diff-filter=a` for the files to read at the merge base, `--diff-filter=d` for the files to read from disk.
     *
     * @param  list<string>  $filter
     * @return list<string>
     */
    private function changedFiles(string $mergeBase, array $filter): array
    {
        return $this->paths(['diff', '-z', '--name-only', '--no-renames', ...$filter, $mergeBase]);
    }

    /**
     * @return list<string>
     */
    private function untrackedFiles(): array
    {
        return $this->paths(['ls-files', '-z', '--others', '--exclude-standard']);
    }

    /**
     * @param  list<string>  $arguments
     * @return list<string>
     */
    private function paths(array $arguments): array
    {
        return array_values(array_filter(explode("\0", $this->git([...$arguments, '--', '*.php']))));
    }

    /**
     * Finds the comments in a file, skipping type-only docblocks.
     *
     * Blade views also get `{{-- --}}` and `<!-- -->` matched by pattern, and their `@php` blocks tokenized, since the
     * PHP tokenizer sees none of those.
     *
     * @return list<array{line: int, text: string}>
     */
    private function comments(string $path, string $source): array
    {
        $comments = $this->phpComments($source);
        if (! str_ends_with($path, '.blade.php')) {
            return $comments;
        }

        preg_match_all('/\{\{--.*?--\}\}|<!--.*?-->/s', $source, $matches, PREG_OFFSET_CAPTURE);
        foreach ($matches[0] as [$text, $offset]) {
            $comments[] = ['line' => $this->lineAt($source, $offset), 'text' => $text];
        }

        preg_match_all('/@php\b(.*?)@endphp/s', $source, $blocks, PREG_OFFSET_CAPTURE);
        foreach ($blocks[1] as [$body, $offset]) {
            foreach ($this->phpComments("<?php {$body}") as $comment) {
                $comments[] = ['line' => $this->lineAt($source, $offset) + $comment['line'] - 1, 'text' => $comment['text']];
            }
        }

        return $comments;
    }

    /**
     * Finds the comments the PHP tokenizer sees in a source, skipping type-only docblocks.
     *
     * @return list<array{line: int, text: string}>
     */
    private function phpComments(string $source): array
    {
        $comments = [];
        foreach (token_get_all($source) as $token) {
            if (is_array($token) && in_array($token[0], [T_COMMENT, T_DOC_COMMENT], true) && ! $this->isTypeOnlyDocblock($token)) {
                $comments[] = ['line' => $token[2], 'text' => $token[1]];
            }
        }

        return $comments;
    }

    /** The 1-based line number of a byte offset in a source. */
    private function lineAt(string $source, int $offset): int
    {
        return substr_count($source, "\n", 0, $offset) + 1;
    }

    /**
     * Whether a token is a docblock whose every non-empty line is a type tag, which the lint allows.
     *
     * @param  array{0: int, 1: string, 2: int}  $token
     */
    private function isTypeOnlyDocblock(array $token): bool
    {
        if ($token[0] !== T_DOC_COMMENT) {
            return false;
        }
        $body = preg_replace('#^/\*\*|\*/$#', '', $token[1]);
        $lines = array_filter(array_map(fn (string $line): string => trim(ltrim(trim($line), '*')), explode("\n", $body)));

        return $lines !== [] && array_all($lines, $this->isTypeTagLine(...));
    }

    /**
     * Whether a docblock line is a type tag with nothing after its type and variable, so no prose rides along.
     *
     * `@template T of X` may name its bound, and `@method` may hold a whole signature.
     */
    private function isTypeTagLine(string $line): bool
    {
        if (preg_match(self::TYPE_TAG, $line, $match) !== 1) {
            return false;
        }
        [$tag, $rest] = [$match[1], $match[2] ?? ''];
        if ($tag === 'method') {
            return true;
        }

        do {
            $rest = preg_replace('/<[^<>]*>|\{[^{}]*\}|\([^()]*\)|\[[^\[\]]*\]/', '', $rest, -1, $collapsed);
        } while ($collapsed > 0);
        $words = preg_split('/\s+/', preg_replace('/\s*([|&:,])\s*/', '$1', $rest), -1, PREG_SPLIT_NO_EMPTY);

        if (str_starts_with($tag, 'template')) {
            return count($words) === 1 || (count($words) === 3 && in_array($words[1], ['of', 'as'], true));
        }
        $isVariable = fn (string $word): bool => preg_match('/^&?(\.\.\.)?\$\w+$/', $word) === 1;

        return match (count($words)) {
            0, 1 => true,
            2 => $isVariable($words[1]),
            default => false,
        };
    }

    /**
     * Returns the comments in `$after` with no match in `$before`, matching whitespace-normalized text across files.
     *
     * Each comment on the base matches at most once, so a moved comment passes but a duplicated one is reported.
     *
     * @template TComment of array{line: int, text: string}
     *
     * @param  list<array{line: int, text: string}>  $before
     * @param  list<TComment>  $after
     * @return list<TComment>
     */
    private function addedComments(array $before, array $after): array
    {
        $unmatchedOnBase = array_count_values(array_map(fn (array $comment): string => $this->normalize($comment['text']), $before));

        $added = [];
        foreach ($after as $comment) {
            $key = $this->normalize($comment['text']);
            if (($unmatchedOnBase[$key] ?? 0) > 0) {
                $unmatchedOnBase[$key]--;
            } else {
                $added[] = $comment;
            }
        }

        return $added;
    }

    /** Collapses whitespace so reindented or rewrapped comments compare equal. */
    private function normalize(string $comment): string
    {
        return preg_replace('/\s+/', ' ', trim($comment));
    }

    /** Flattens a comment to one line, truncated to PREVIEW_LENGTH, for the report. */
    private function preview(string $comment): string
    {
        $flat = $this->normalize($comment);

        return strlen($flat) > self::PREVIEW_LENGTH ? substr($flat, 0, self::PREVIEW_LENGTH - strlen('...')).'...' : $flat;
    }
}
