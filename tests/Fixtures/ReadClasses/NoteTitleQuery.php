<?php

declare(strict_types=1);

namespace Tests\Fixtures\ReadClasses;

use Tests\Fixtures\ModelQueryOwnership\Resolvers\NoteCountResolver;

/**
 * A query class wrapped around a resolver: still a read that should be a resolver itself.
 */
final class NoteTitleQuery
{
    public function count(): int
    {
        return new NoteCountResolver()->resolve();
    }
}
