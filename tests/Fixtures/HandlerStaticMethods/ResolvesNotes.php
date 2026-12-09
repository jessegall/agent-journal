<?php

declare(strict_types=1);

namespace Tests\Fixtures\HandlerStaticMethods;

/**
 * A trait a handler uses, with a static method, found, and a trait of its own, whose static method is found too.
 */
trait ResolvesNotes
{
    use ValidatesNotes;

    /**
     * @param  list<string>  $ids
     * @return list<Note>
     */
    private static function notesOf(array $ids): array
    {
        return array_map(static fn (string $id) => new Note($id), $ids);
    }
}
