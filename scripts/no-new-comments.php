<?php

const PREVIEW_LENGTH = 80;

const TYPE_TAG = '/^@(var|param|return|throws|use|extends|implements|mixin|method|property(-read|-write)?|template(-covariant|-contravariant)?|(phpstan|psalm)-[\\w-]+)\\b/';

$base = 'origin/main';
foreach (array_slice($argv, 1) as $argument) {
    if (str_starts_with($argument, '--base=')) {
        $base = substr($argument, strlen('--base='));
    } else {
        fwrite(STDERR, "Unknown argument: {$argument}\n");
        exit(2);
    }
}

chdir(trim(git(['rev-parse', '--show-toplevel'])));
$mergeBase = trim(git(['merge-base', $base, 'HEAD']));
['before' => $basePaths, 'after' => $currentPaths] = changedFiles($mergeBase);

$commentsOnBase = [];
foreach ($basePaths as $path) {
    array_push($commentsOnBase, ...comments($path, git(['show', "{$mergeBase}:{$path}"])));
}
$commentsNow = [];
foreach ($currentPaths as $path) {
    foreach (comments($path, file_get_contents($path)) as $comment) {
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
 * @param  list<string>  $arguments
 */
function git(array $arguments): string
{
    $command = 'git '.implode(' ', array_map('escapeshellarg', $arguments));
    exec($command, $output, $status);
    if ($status !== 0) {
        fwrite(STDERR, "{$command} failed\n");
        exit(2);
    }

    return implode("\n", $output);
}

/**
 * @return array{before: list<string>, after: list<string>}
 */
function changedFiles(string $mergeBase): array
{
    $before = [];
    $after = [];
    foreach (array_filter(explode("\n", git(['diff', '--name-status', '-M', $mergeBase]))) as $line) {
        [$status, $path, $renamedOrCopiedTo] = array_pad(explode("\t", $line), 3, null);
        match ($status[0]) {
            'A' => $after[] = $path,
            'D' => $before[] = $path,
            'R' => [$before[] = $path, $after[] = $renamedOrCopiedTo],
            'C' => $after[] = $renamedOrCopiedTo,
            default => [$before[] = $path, $after[] = $path],
        };
    }
    array_push($after, ...array_filter(explode("\n", git(['ls-files', '--others', '--exclude-standard']))));

    $isPhp = fn (string $path): bool => str_ends_with($path, '.php');

    return [
        'before' => array_values(array_filter($before, $isPhp)),
        'after' => array_values(array_filter($after, fn (string $path): bool => $isPhp($path) && is_file($path))),
    ];
}

/**
 * @return list<array{line: int, text: string}>
 */
function comments(string $path, string $source): array
{
    if (str_ends_with($path, '.blade.php')) {
        preg_match_all('/\{\{--.*?--\}\}|<!--.*?-->/s', $source, $matches, PREG_OFFSET_CAPTURE);

        return array_map(fn (array $match): array => [
            'line' => substr_count($source, "\n", 0, $match[1]) + 1,
            'text' => $match[0],
        ], $matches[0]);
    }

    $comments = [];
    foreach (token_get_all($source) as $token) {
        if (is_array($token) && in_array($token[0], [T_COMMENT, T_DOC_COMMENT], true) && ! isTypeOnlyDocblock($token)) {
            $comments[] = ['line' => $token[2], 'text' => $token[1]];
        }
    }

    return $comments;
}

/**
 * @param  array{0: int, 1: string, 2: int}  $token
 */
function isTypeOnlyDocblock(array $token): bool
{
    if ($token[0] !== T_DOC_COMMENT) {
        return false;
    }
    $body = preg_replace('#^/\*\*|\*/$#', '', $token[1]);
    $lines = array_filter(array_map(fn (string $line): string => trim(ltrim(trim($line), '*')), explode("\n", $body)));

    return $lines !== [] && array_all($lines, fn (string $line): bool => preg_match(TYPE_TAG, $line) === 1);
}

/**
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

function normalize(string $comment): string
{
    return preg_replace('/\s+/', ' ', trim($comment));
}

function preview(string $comment): string
{
    $flat = normalize($comment);

    return strlen($flat) > PREVIEW_LENGTH ? substr($flat, 0, PREVIEW_LENGTH - strlen('...')).'...' : $flat;
}
