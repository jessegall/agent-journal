<?php

declare(strict_types=1);

namespace Tests\Fixtures\DirectFileAccessValidator;

final class ReadsDisk
{
    public function text(): string
    {
        return (string) file_get_contents('notes.txt');
    }
}
