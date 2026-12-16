<?php

declare(strict_types=1);

namespace Tests\Fixtures\FileFunctions;

use SplFileObject;

final class Notebook
{
    public function text(string $path): string
    {
        return (string) file_get_contents($path);
    }

    public function firstLine(string $path): string
    {
        return (string) new SplFileObject($path)->fgets();
    }

    /**
     * @param  resource  $stream
     */
    public function next(mixed $stream): string
    {
        return (string) fgets($stream);
    }
}
