<?php

/** The longest comment preview the report prints, in characters, ellipsis included. */
const PREVIEW_LENGTH = 80;

/** Matches the docblock tags that carry a type rather than prose, capturing the tag name and what follows it. */
const TYPE_TAG = '/^@(var|param|return|throws|use|extends|implements|mixin|method|property(?:-read|-write)?|template(?:-covariant|-contravariant)?|(?:phpstan|psalm)-[\\w-]+)(?:\\s+(.*))?$/';

$base = 'origin/main';
foreach (array_slice($argv, 1) as $argument) {
    if (str_starts_with($argument, '--base=')) {
        $base = substr($argument, strlen('--base='));
    } else {
        fwrite(STDERR, "Unknown argument: {$argument}\n");
        exit(2);
    }
}

// git reports changed paths from the repository root, so a run from a subdirectory would miss every file.
chdir(trim(git(['rev-parse', '--show-toplevel'])));
$mergeBase = trim(git(['merge-base', $base, 'HEAD']));
['before' => $basePaths, 'after' => $currentPaths] = changedFiles($mergeBase);

$commentsOnBase = [];
foreach ($basePaths as $path) {
    array_push($commentsOnBase, ...comments($path, git(['show', "{$mergeBase}:{$path}"])));
}
$commentsNow = [];
foreach ($currentPaths as $path) {
    $source = @file_get_contents($path);
    if ($source === false) {
        fwrite(STDERR, "Could not read {$path}\n");
        exit(2);
    }
    foreach (comments($path, $source) as $comment) {
        $commentsNow[] = [...$comment, 'path' => $path];
    }
}

$newComments = array_map(
    fn (array $comment): string => sprintf('%s:%d  %s', $comment['path'], $comment['line'], preview($comment['text'])),
    addedComments($commentsOnBase, $commentsNow),
);

if ($newComments === []) {
    echo "No new comments since {$base}.\n";
    exit(0);
}

echo 'This branch adds '.count($newComments)." comment(s) since {$base}:\n\n";
echo implode("\n", $newComments)."\n\n";
echo "Comments are forbidden until the docs pass. Make the code say it instead: a clearer name,\n";
echo "a smaller function, a named constant. Type-only docblocks (@var, @param, @return...) are allowed.\n";
exit(1);

/**
 * Runs git and returns its standard output, exiting the script with status 2 when git fails.
 *
 * @param  list<string>  $arguments
 */
function git(array $arguments): string
{
    $process = proc_open(['git', ...$arguments], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
    $output = stream_get_contents($pipes[1]);
    $error = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    if (proc_close($process) !== 0) {
        fwrite(STDERR, 'git '.implode(' ', $arguments)." failed: {$error}");
        exit(2);
    }

    return $output;
}

/**
 * Lists the PHP and Blade files the working tree changes since the merge base, untracked files included.
 *
 * `before` holds the paths to read at the merge base, `after` the paths to read from disk.
 *
 * @return array{before: list<string>, after: list<string>}
 */
function changedFiles(string $mergeBase): array
{
    $paths = fn (array $arguments): array => array_values(array_filter(explode("\0", git([...$arguments, '--', '*.php']))));

    return [
        'before' => $paths(['diff', '-z', '--name-only', '--no-renames', '--diff-filter=a', $mergeBase]),
        'after' => [
            ...$paths(['diff', '-z', '--name-only', '--no-renames', '--diff-filter=d', $mergeBase]),
            ...$paths(['ls-files', '-z', '--others', '--exclude-standard']),
        ],
    ];
}

/**
 * Finds the comments in a file, skipping type-only docblocks.
 *
 * Blade views also get `{{-- --}}` and `<!-- -->` matched by pattern, and their `@php` blocks tokenized, since the
 * PHP tokenizer sees none of those.
 *
 * @return list<array{line: int, text: string}>
 */
function comments(string $path, string $source): array
{
    $comments = phpComments($source);
    if (! str_ends_with($path, '.blade.php')) {
        return $comments;
    }

    preg_match_all('/\{\{--.*?--\}\}|<!--.*?-->/s', $source, $matches, PREG_OFFSET_CAPTURE);
    foreach ($matches[0] as [$text, $offset]) {
        $comments[] = ['line' => lineAt($source, $offset), 'text' => $text];
    }

    preg_match_all('/@php\b(.*?)@endphp/s', $source, $blocks, PREG_OFFSET_CAPTURE);
    foreach ($blocks[1] as [$body, $offset]) {
        foreach (phpComments("<?php {$body}") as $comment) {
            $comments[] = ['line' => lineAt($source, $offset) + $comment['line'] - 1, 'text' => $comment['text']];
        }
    }

    return $comments;
}

/**
 * Finds the comments the PHP tokenizer sees in a source, skipping type-only docblocks.
 *
 * @return list<array{line: int, text: string}>
 */
function phpComments(string $source): array
{
    $comments = [];
    foreach (token_get_all($source) as $token) {
        if (is_array($token) && in_array($token[0], [T_COMMENT, T_DOC_COMMENT], true) && ! isTypeOnlyDocblock($token)) {
            $comments[] = ['line' => $token[2], 'text' => $token[1]];
        }
    }

    return $comments;
}

/** The 1-based line number of a byte offset in a source. */
function lineAt(string $source, int $offset): int
{
    return substr_count($source, "\n", 0, $offset) + 1;
}

/**
 * Whether a token is a docblock whose every non-empty line is a type tag, which the lint allows.
 *
 * @param  array{0: int, 1: string, 2: int}  $token
 */
function isTypeOnlyDocblock(array $token): bool
{
    if ($token[0] !== T_DOC_COMMENT) {
        return false;
    }
    $body = preg_replace('#^/\*\*|\*/$#', '', $token[1]);
    $lines = array_filter(array_map(fn (string $line): string => trim(ltrim(trim($line), '*')), explode("\n", $body)));

    return $lines !== [] && array_all($lines, isTypeTagLine(...));
}

/**
 * Whether a docblock line is a type tag with nothing after its type and variable, so no prose rides along.
 *
 * `@template T of X` may name its bound, and `@method` may hold a whole signature.
 */
function isTypeTagLine(string $line): bool
{
    if (preg_match(TYPE_TAG, $line, $match) !== 1) {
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
function addedComments(array $before, array $after): array
{
    $unmatchedOnBase = array_count_values(array_map(fn (array $comment): string => normalize($comment['text']), $before));

    $added = [];
    foreach ($after as $comment) {
        $key = normalize($comment['text']);
        if (($unmatchedOnBase[$key] ?? 0) > 0) {
            $unmatchedOnBase[$key]--;
        } else {
            $added[] = $comment;
        }
    }

    return $added;
}

/** Collapses whitespace so reindented or rewrapped comments compare equal. */
function normalize(string $comment): string
{
    return preg_replace('/\s+/', ' ', trim($comment));
}

/** Flattens a comment to one line, truncated to PREVIEW_LENGTH, for the report. */
function preview(string $comment): string
{
    $flat = normalize($comment);

    return strlen($flat) > PREVIEW_LENGTH ? substr($flat, 0, PREVIEW_LENGTH - strlen('...')).'...' : $flat;
}
