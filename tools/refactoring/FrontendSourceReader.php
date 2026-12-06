<?php

declare(strict_types=1);

require_once __DIR__.'/FrontendSourceReadFailed.php';

final class FrontendSourceReader
{
    /** @var resource|false */
    private mixed $process = false;

    /** @var array<int, resource> */
    private array $pipes = [];

    public function __construct(private readonly string $script) {}

    public function __destruct()
    {
        if (is_resource($this->process)) {
            array_map(fclose(...), $this->pipes);
            proc_close($this->process);
        }
    }

    /** @return list<mixed> */
    public function read(string $path, string $code): array
    {
        if ($this->process === false) {
            $this->startLister();
        }

        $request = json_encode([$path, $code], JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE)."\n";
        $written = fwrite($this->pipes[0], $request);

        if ($written !== strlen($request)) {
            throw FrontendSourceReadFailed::at($path);
        }

        $reply = fgets($this->pipes[1]);

        if ($reply === false) {
            throw FrontendSourceReadFailed::at($path);
        }

        return json_decode($reply, true, flags: JSON_THROW_ON_ERROR);
    }

    private function startLister(): void
    {
        $command = [
            'node',
            '--experimental-strip-types',
            $this->script,
            '--stdin',
        ];
        $this->process = proc_open($command, [0 => ['pipe', 'r'], 1 => ['pipe', 'w']], $this->pipes);

        if ($this->process === false) {
            throw FrontendSourceReadFailed::at($this->script);
        }
    }
}
