<?php

declare(strict_types=1);

namespace Tests\Fixtures\Architecture\ModelResolverUse\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A model that reads its sibling through a resolver: the scan finds it.
 */
final class Note extends Model
{
    /**
     * The newest note of the same author.
     */
    public function newestSibling(): self
    {
        return \Tests\Fixtures\Architecture\ModelResolverUse\Resolvers\NoteResolver::newestOf($this);
    }
}
