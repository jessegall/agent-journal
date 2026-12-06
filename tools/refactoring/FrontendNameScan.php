<?php

declare(strict_types=1);

use Tests\Support\ScanCache\FileScan;
use Tests\Support\ScanCache\ParsedFile;

/**
 * @implements FileScan<DeclaredName>
 */
final class FrontendNameScan implements FileScan
{
    private const string LISTER = __DIR__.'/list-frontend-names.ts';

    /** @var resource|false */
    private mixed $process = false;

    /** @var array<int, resource> */
    private array $pipes = [];

    public function __construct(private readonly string $root) {}

    public function __destruct()
    {
        if (is_resource($this->process)) {
            array_map(fclose(...), $this->pipes);
            proc_close($this->process);
        }
    }

    public function key(): string
    {
        $version = sha1_file(self::LISTER).sha1_file(__DIR__.'/frontendNames.ts')
            .sha1_file(__DIR__.'/declared-names.php').sha1_file(__DIR__.'/name-word-splitting.php');

        return 'frontend-names-'.sha1($version);
    }

    public function resultsIn(ParsedFile $file): array
    {
        $path = projectPath($file->path, $this->root);

        if ($this->process === false) {
            $this->startLister();
        }

        $request = json_encode([$path, $file->code], JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE)."\n";
        $written = fwrite($this->pipes[0], $request);

        if ($written !== strlen($request)) {
            throw FrontendNameReadFailed::at($path);
        }

        $reply = fgets($this->pipes[1]);

        if ($reply === false) {
            throw FrontendNameReadFailed::at($path);
        }

        /** @var list<array{string, string, string}> $names */
        $names = json_decode($reply, true, flags: JSON_THROW_ON_ERROR);

        return array_map(fn (array $name) => new DeclaredName(...$name), $names);
    }

    private function startLister(): void
    {
        $command = ['node', '--experimental-strip-types', self::LISTER, '--stdin'];
        $this->process = proc_open($command, [0 => ['pipe', 'r'], 1 => ['pipe', 'w']], $this->pipes);

        if ($this->process === false) {
            throw FrontendNameReadFailed::at(self::LISTER);
        }
    }
}

final class FrontendNameReadFailed extends RuntimeException
{
    public static function at(string $path): self
    {
        return new self("The frontend name lister failed while reading {$path}.");
    }
}
