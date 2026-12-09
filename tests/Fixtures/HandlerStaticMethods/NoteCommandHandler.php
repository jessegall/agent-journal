<?php

declare(strict_types=1);

namespace Tests\Fixtures\HandlerStaticMethods;

use App\Bus\Contracts\CommandHandler;

/**
 * The base every note handler extends: its static method is found.
 */
abstract readonly class NoteCommandHandler implements CommandHandler
{
    protected static function noteKeyOf(string $id): string
    {
        return "note:{$id}";
    }
}
