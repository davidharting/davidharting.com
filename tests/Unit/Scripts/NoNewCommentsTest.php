<?php

use PHPUnit\Framework\TestCase;
use Symfony\Component\Process\Process;

/**
 * Runs a command in the given directory and returns the finished process.
 *
 * @param  list<string>  $command
 */
function runInRepository(string $directory, array $command): Process
{
    $process = new Process($command, $directory);
    $process->run();

    return $process;
}

/** Stages every change in the repository, untracked files included, and commits it. */
function commitEverything(string $repository, string $message): void
{
    runInRepository($repository, ['git', 'add', '-A']);
    runInRepository($repository, ['git', '-c', 'user.name=Test', '-c', 'user.email=test@example.com', 'commit', '-q', '-m', $message]);
}

/** Runs the comment lint from the given directory against the test repository's `main` branch. */
function lintComments(string $directory): Process
{
    return runInRepository($directory, [PHP_BINARY, dirname(__DIR__, 3).'/scripts/no-new-comments.php', '--base=main']);
}

beforeEach(function () {
    /** @var TestCase $this */
    $this->repository = sys_get_temp_dir().'/no-new-comments-'.bin2hex(random_bytes(6));
    mkdir($this->repository);
    runInRepository($this->repository, ['git', 'init', '-q', '-b', 'main']);

    file_put_contents("{$this->repository}/Existing.php", <<<'PHP'
        <?php

        // A comment that is already on main.
        function existing(): int
        {
            return 1;
        }
        PHP);
    commitEverything($this->repository, 'Base');
    runInRepository($this->repository, ['git', 'checkout', '-q', '-b', 'feature']);
});

afterEach(function () {
    /** @var TestCase $this */
    (new Process(['rm', '-rf', $this->repository]))->run();
});

test('passes when the branch adds code without comments', function () {
    /** @var TestCase $this */
    file_put_contents("{$this->repository}/Added.php", "<?php\n\nfunction added(): int\n{\n    return 2;\n}\n");

    $lint = lintComments($this->repository);

    expect($lint->getExitCode())->toBe(0)
        ->and($lint->getOutput())->toContain('No new comments');
});

test('ignores comments that were already on main', function () {
    /** @var TestCase $this */
    file_put_contents("{$this->repository}/Existing.php", "\nfunction another(): void {}\n", FILE_APPEND);

    expect(lintComments($this->repository)->getExitCode())->toBe(0);
});

test('fails on a line comment the branch adds, naming the file and line', function () {
    /** @var TestCase $this */
    file_put_contents("{$this->repository}/Added.php", "<?php\n\n// Explain the number.\n\$number = 2;\n");

    $lint = lintComments($this->repository);

    expect($lint->getExitCode())->toBe(1)
        ->and($lint->getOutput())->toContain('Added.php:3  // Explain the number.');
});

test('fails on comments added in committed, uncommitted and untracked files alike', function () {
    /** @var TestCase $this */
    file_put_contents("{$this->repository}/Committed.php", "<?php\n\n# Committed.\n");
    commitEverything($this->repository, 'Add a commented file');
    file_put_contents("{$this->repository}/Existing.php", "\n/* Uncommitted. */\n", FILE_APPEND);
    file_put_contents("{$this->repository}/Untracked.php", "<?php\n\n// Untracked.\n");

    $output = lintComments($this->repository)->getOutput();

    expect($output)->toContain('Committed.php:3  # Committed.')
        ->and($output)->toContain('Existing.php:8  /* Uncommitted. */')
        ->and($output)->toContain('Untracked.php:3  // Untracked.');
});

test('fails on a docblock with prose but allows one made only of type tags', function () {
    /** @var TestCase $this */
    file_put_contents("{$this->repository}/Added.php", <<<'PHP'
        <?php

        /**
         * Adds the numbers.
         *
         * @param  list<int>  $numbers
         */
        function sum(array $numbers): int
        {
            /** @var int $total */
            $total = array_sum($numbers);

            return $total;
        }
        PHP);

    $output = lintComments($this->repository)->getOutput();

    expect($output)->toContain('Added.php:3  /** * Adds the numbers.')
        ->and($output)->not->toContain('@var int $total');
});

test('fails on Blade and HTML comments in Blade views', function () {
    /** @var TestCase $this */
    file_put_contents("{$this->repository}/page.blade.php", "<div>\n    {{-- Blade note --}}\n    <!-- HTML note -->\n</div>\n");

    $output = lintComments($this->repository)->getOutput();

    expect($output)->toContain('page.blade.php:2  {{-- Blade note --}}')
        ->and($output)->toContain('page.blade.php:3  <!-- HTML note -->');
});

test('treats an edited comment as a new one', function () {
    /** @var TestCase $this */
    file_put_contents(
        "{$this->repository}/Existing.php",
        str_replace('already on main', 'reworded on the branch', file_get_contents("{$this->repository}/Existing.php")),
    );

    expect(lintComments($this->repository)->getOutput())->toContain('Existing.php:3  // A comment that is reworded on the branch.');
});

test('carries existing comments through a renamed file', function () {
    /** @var TestCase $this */
    runInRepository($this->repository, ['git', 'mv', 'Existing.php', 'Renamed.php']);

    expect(lintComments($this->repository)->getExitCode())->toBe(0);
});

test('carries a comment through code moved to another file', function () {
    /** @var TestCase $this */
    $existing = file_get_contents("{$this->repository}/Existing.php");
    file_put_contents("{$this->repository}/Moved.php", $existing);
    unlink("{$this->repository}/Existing.php");
    file_put_contents("{$this->repository}/Existing.php", "<?php\n");

    expect(lintComments($this->repository)->getExitCode())->toBe(0);
});

test('fails on prose behind a tag that carries no type, like @todo', function () {
    /** @var TestCase $this */
    file_put_contents("{$this->repository}/Added.php", "<?php\n\n/** @todo Remove this hack. */\n\$number = 2;\n");

    expect(lintComments($this->repository)->getOutput())->toContain('Added.php:3  /** @todo Remove this hack. */');
});

test('checks the whole repository when run from a subdirectory', function () {
    /** @var TestCase $this */
    mkdir("{$this->repository}/app");
    file_put_contents("{$this->repository}/Added.php", "<?php\n\n// Explain the number.\n");

    expect(lintComments("{$this->repository}/app")->getOutput())->toContain('Added.php:3  // Explain the number.');
});
