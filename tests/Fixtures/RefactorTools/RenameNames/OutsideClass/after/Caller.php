<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\RenameNames\OutsideClass;

use Illuminate\Support\Collection;
use Tests\Fixtures\RefactorTools\RenameNames\OutsideClass\Target\Walk;

/**
 * Calls a method of the same name on a project class and on a class outside the project.
 */
final class Caller
{
    /**
     * Calls the project class, whose method is renamed.
     */
    public function walk(Walk $walk): string
    {
        return $walk->listen('a');
    }

    /**
     * Calls a collection, whose method of the same name stays.
     */
    public function collect(): mixed
    {
        $calls = self::calls();

        return $calls->hear('b');
    }

    /**
     * A collection of calls.
     */
    private static function calls(): Collection
    {
        return new Collection();
    }
}
