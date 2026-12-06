<?php

declare(strict_types=1);

namespace Tests\Fixtures\HttpContainerAccess\Http;

use Illuminate\Container\Container;
use Illuminate\Support\Facades\App as Application;

final class NotePage
{
    /** @return array<int, mixed> */
    public function hidden(): array
    {
        return [
            app(NoteReader::class),
            resolve(NoteReader::class),
            Container::getInstance()->make(NoteReader::class),
            Application::make(NoteReader::class),
        ];
    }

    public function injected(NoteReader $reader): string
    {
        return $reader->read();
    }
}

final class NoteReader
{
    public function read(): string
    {
        return 'Note';
    }
}
