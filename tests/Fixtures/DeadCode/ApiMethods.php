<?php

declare(strict_types=1);

namespace Tests\Fixtures\DeadCode;

use App\Engine\Domains\Contracts\DomainApi;

/**
 * A domain's API whose method nothing calls yet: a public way in, so not dead.
 */
final readonly class NotesApi implements DomainApi
{
    public function noteOf(string $id): string
    {
        return $id;
    }
}

/**
 * A class whose method nothing calls: dead.
 */
final class NoteFormatter
{
    public function shout(string $text): string
    {
        return $text;
    }
}
