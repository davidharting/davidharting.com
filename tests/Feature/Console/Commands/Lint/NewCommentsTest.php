<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;
use Tests\TestCase;

/**
 * Runs a command in the given directory, isolated from the machine's git config, and returns the finished process.
 *
 * @param  list<string>  $command
 */
function runInRepository(string $directory, array $command): Process
{
    $process = new Process($command, $directory, ['GIT_CONFIG_GLOBAL' => '/dev/null', 'GIT_CONFIG_NOSYSTEM' => '1']);
    $process->run();

    return $process;
}

/**
 * Runs a git command in the repository and fails the test if git does.
 *
 * @param  list<string>  $arguments
 */
function gitInRepository(string $repository, array $arguments): void
{
    $git = runInRepository($repository, ['git', '-c', 'user.name=Test', '-c', 'user.email=test@example.com', ...$arguments]);

    expect($git->getExitCode())->toBe(0, $git->getErrorOutput());
}

/** Writes a file into the repository, creating its directory. */
function writeInRepository(string $repository, string $path, string $contents): void
{
    $directory = dirname("{$repository}/{$path}");
    if (! is_dir($directory)) {
        mkdir($directory, recursive: true);
    }
    file_put_contents("{$repository}/{$path}", $contents);
}

/**
 * Runs the comment lint from the given directory against `$base` (default `main`) in the test repository.
 *
 * @return array{exitCode: int, output: string}
 */
function lintComments(string $directory, string $base = 'main'): array
{
    $workingDirectory = getcwd();
    chdir($directory);

    try {
        $exitCode = Artisan::call('lint:new-comments', ['--base' => $base]);

        return ['exitCode' => $exitCode, 'output' => Artisan::output()];
    } finally {
        chdir($workingDirectory);
    }
}

beforeEach(function () {
    /** @var TestCase $this */
    $this->repository = sys_get_temp_dir().'/lint-new-comments-'.bin2hex(random_bytes(6));
    mkdir($this->repository);
    gitInRepository($this->repository, ['init', '-q', '-b', 'main']);

    writeInRepository($this->repository, 'Existing.php', <<<'PHP'
        <?php

        // A comment that is already on main.
        function existing(): int
        {
            return 1;
        }

        PHP);
    gitInRepository($this->repository, ['add', '-A']);
    gitInRepository($this->repository, ['commit', '-q', '-m', 'Base']);
    gitInRepository($this->repository, ['checkout', '-q', '-b', 'feature']);
});

afterEach(function () {
    /** @var TestCase $this */
    File::deleteDirectory($this->repository);
});

test('passes when the branch adds code without comments', function () {
    /** @var TestCase $this */
    writeInRepository($this->repository, 'Added.php', <<<'PHP'
        <?php

        function added(): int
        {
            return 2;
        }
        PHP);

    $lint = lintComments($this->repository);

    expect($lint['exitCode'])->toBe(0)
        ->and($lint['output'])->toContain('No new comments');
});

test('ignores a comment already on main in a file the branch edits', function () {
    /** @var TestCase $this */
    file_put_contents("{$this->repository}/Existing.php", "function another(): void {}\n", FILE_APPEND);

    expect(lintComments($this->repository)['exitCode'])->toBe(0);
});

test('fails on a line comment the branch adds, naming the file and line', function () {
    /** @var TestCase $this */
    writeInRepository($this->repository, 'Added.php', <<<'PHP'
        <?php

        // Explain the number.
        $number = 2;
        PHP);

    $lint = lintComments($this->repository);

    expect($lint['exitCode'])->toBe(1)
        ->and($lint['output'])->toContain('Added.php:3  // Explain the number.');
});

test('fails on comments added in committed, uncommitted and untracked files alike', function () {
    /** @var TestCase $this */
    writeInRepository($this->repository, 'Committed.php', "<?php\n\n# Committed.\n");
    gitInRepository($this->repository, ['add', '-A']);
    gitInRepository($this->repository, ['commit', '-q', '-m', 'Add a commented file']);
    file_put_contents("{$this->repository}/Existing.php", "/* Uncommitted. */\n", FILE_APPEND);
    writeInRepository($this->repository, 'Untracked.php', "<?php\n\n// Untracked.\n");

    $lint = lintComments($this->repository);

    expect($lint['exitCode'])->toBe(1)
        ->and($lint['output'])->toContain('Committed.php:3  # Committed.')
        ->and($lint['output'])->toContain('Existing.php:8  /* Uncommitted. */')
        ->and($lint['output'])->toContain('Untracked.php:3  // Untracked.');
});

test('fails on a docblock with prose, even beside type tags', function () {
    /** @var TestCase $this */
    writeInRepository($this->repository, 'Added.php', <<<'PHP'
        <?php

        /**
         * Adds the numbers.
         *
         * @param  list<int>  $numbers
         */
        function sum(array $numbers): int
        {
            return array_sum($numbers);
        }
        PHP);

    $lint = lintComments($this->repository);

    expect($lint['exitCode'])->toBe(1)
        ->and($lint['output'])->toContain('Added.php:3  /** * Adds the numbers.');
});

test('fails on a tag that carries prose', function (string $docblock) {
    /** @var TestCase $this */
    writeInRepository($this->repository, 'Added.php', "<?php\n\n{$docblock}\nfunction added(int \$age): int { return \$age; }\n");

    $lint = lintComments($this->repository);

    expect($lint['exitCode'])->toBe(1)
        ->and($lint['output'])->toContain("Added.php:3  {$docblock}");
})->with([
    'a @param description' => '/** @param int $age In years, because the API rejects months. */',
    'a @return description' => '/** @return int Whether the user may vote. */',
    'a one-word @return description' => '/** @return int Count */',
    'a tag that carries no type' => '/** @todo Remove this hack. */',
]);

test('allows docblocks made only of type tags', function () {
    /** @var TestCase $this */
    writeInRepository($this->repository, 'Added.php', <<<'PHP'
        <?php

        /**
         * @template TKey of array-key
         *
         * @param  array<TKey, array{id: int, tags: list<string>}>  $rows
         * @param  callable(int, string): bool  $filter
         * @param  int|null  ...$rest
         * @return list<int>
         *
         * @throws RuntimeException
         */
        function ids(array $rows, callable $filter, ?int ...$rest): array
        {
            /** @var list<int> $ids */
            $ids = array_column($rows, 'id');

            return $ids;
        }
        PHP);

    expect(lintComments($this->repository)['exitCode'])->toBe(0);
});

test('fails on Blade, HTML and @php comments in Blade views', function () {
    /** @var TestCase $this */
    writeInRepository($this->repository, 'page.blade.php', <<<'BLADE'
        <div>
            {{-- Blade note --}}
            <!-- HTML note -->
            @php
                // PHP note
                $total = 1;
            @endphp
        </div>
        BLADE);

    $lint = lintComments($this->repository);

    expect($lint['exitCode'])->toBe(1)
        ->and($lint['output'])->toContain('page.blade.php:2  {{-- Blade note --}}')
        ->and($lint['output'])->toContain('page.blade.php:3  <!-- HTML note -->')
        ->and($lint['output'])->toContain('page.blade.php:5  // PHP note');
});

test('fails on a comment the branch edits', function () {
    /** @var TestCase $this */
    $existing = file_get_contents("{$this->repository}/Existing.php");
    file_put_contents("{$this->repository}/Existing.php", str_replace('already on main', 'reworded on the branch', $existing));

    $lint = lintComments($this->repository);

    expect($lint['exitCode'])->toBe(1)
        ->and($lint['output'])->toContain('Existing.php:3  // A comment that is reworded on the branch.');
});

test('fails on a second copy of a comment already on main', function () {
    /** @var TestCase $this */
    file_put_contents("{$this->repository}/Existing.php", "// A comment that is already on main.\n", FILE_APPEND);

    $lint = lintComments($this->repository);

    expect($lint['exitCode'])->toBe(1)
        ->and($lint['output'])->toContain('Existing.php:8  // A comment that is already on main.')
        ->and($lint['output'])->not->toContain('Existing.php:3');
});

test('ignores an existing comment when its file is renamed', function () {
    /** @var TestCase $this */
    gitInRepository($this->repository, ['mv', 'Existing.php', 'Renamed.php']);

    expect(lintComments($this->repository)['exitCode'])->toBe(0);
});

test('ignores an existing comment moved into another file', function () {
    /** @var TestCase $this */
    writeInRepository($this->repository, 'Moved.php', file_get_contents("{$this->repository}/Existing.php"));
    file_put_contents("{$this->repository}/Existing.php", "<?php\n");

    expect(lintComments($this->repository)['exitCode'])->toBe(0);
});

test('finds files whose names are not ASCII', function () {
    /** @var TestCase $this */
    writeInRepository($this->repository, 'Café.php', "<?php\n\n// Explain the café.\n");

    expect(lintComments($this->repository)['output'])->toContain('Café.php:3  // Explain the café.');
});

test('checks the whole repository when run from a subdirectory', function () {
    /** @var TestCase $this */
    mkdir("{$this->repository}/app");
    writeInRepository($this->repository, 'Added.php', "<?php\n\n// Explain the number.\n");

    expect(lintComments("{$this->repository}/app")['output'])->toContain('Added.php:3  // Explain the number.');
});

test('exits with status 2 when the base branch does not exist', function () {
    /** @var TestCase $this */
    $lint = lintComments($this->repository, base: 'no-such-branch');

    expect($lint['exitCode'])->toBe(2)
        ->and($lint['output'])->toContain('git merge-base no-such-branch HEAD failed');
});
