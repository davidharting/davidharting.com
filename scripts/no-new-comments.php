<?php

$base = 'origin/main';
foreach (array_slice($argv, 1) as $argument) {
    if (str_starts_with($argument, '--base=')) {
        $base = substr($argument, strlen('--base='));
    } else {
        fwrite(STDERR, "Unknown argument: {$argument}\n");
        exit(2);
    }
}

$mergeBase = trim(git(['merge-base', $base, 'HEAD']));

$newComments = [];
foreach (changedFiles($mergeBase) as $path => $basePath) {
    $current = file_get_contents($path);
    $original = $basePath === null ? '' : git(['show', "{$mergeBase}:{$basePath}"]);

    foreach (addedComments(comments($path, $original), comments($path, $current)) as $comment) {
        $newComments[] = sprintf('%s:%d  %s', $path, $comment['line'], preview($comment['text']));
    }
}

if ($newComments === []) {
    echo "No new comments since {$base}.\n";
    exit(0);
}

echo 'This branch adds '.count($newComments)." comment(s) since {$base}:\n\n";
echo implode("\n", $newComments)."\n\n";
echo "Comments are forbidden until the docs pass. Make the code say it instead: a clearer name,\n";
echo "a smaller function, a named constant. Type-only docblocks (every line an @tag) are allowed.\n";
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
 * @return array<string, string|null>
 */
function changedFiles(string $mergeBase): array
{
    $files = [];
    foreach (array_filter(explode("\n", git(['diff', '--name-status', '-M', $mergeBase]))) as $line) {
        $fields = explode("\t", $line);
        $status = $fields[0][0];
        if ($status === 'D') {
            continue;
        }
        $path = end($fields);
        $files[$path] = match ($status) {
            'A' => null,
            'R', 'C' => $fields[1],
            default => $path,
        };
    }
    foreach (array_filter(explode("\n", git(['ls-files', '--others', '--exclude-standard']))) as $path) {
        $files[$path] = null;
    }

    return array_filter(
        $files,
        fn (string $path): bool => str_ends_with($path, '.php') && is_file($path),
        ARRAY_FILTER_USE_KEY,
    );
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

    return $lines !== [] && array_all($lines, fn (string $line): bool => str_starts_with($line, '@'));
}

/**
 * @param  list<array{line: int, text: string}>  $before
 * @param  list<array{line: int, text: string}>  $after
 * @return list<array{line: int, text: string}>
 */
function addedComments(array $before, array $after): array
{
    $remaining = array_count_values(array_map(fn (array $comment): string => normalize($comment['text']), $before));

    $added = [];
    foreach ($after as $comment) {
        $key = normalize($comment['text']);
        if (($remaining[$key] ?? 0) > 0) {
            $remaining[$key]--;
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

    return strlen($flat) > 80 ? substr($flat, 0, 77).'...' : $flat;
}
