<?php

declare(strict_types=1);

namespace Tests\Fixtures\ModelQueryOwnership\Resolvers;

use App\Support\Resolver\AbstractResolver;
use Tests\Fixtures\ModelQueryOwnership\Note;

/**
 * A resolver, the one place a query may start.
 *
 * @extends AbstractResolver<int>
 */
final class NoteCountResolver extends AbstractResolver
{
    protected function resolveValue(): int
    {
        return Note::query()->count();
    }
}
