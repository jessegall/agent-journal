<?php

declare(strict_types=1);

namespace Tests\Fixtures\ResolverShapes;

/**
 * The narrowings php tools/refactor resolver-scopes writes for a model scope, which take the scope's values.
 */
trait NoteRecordResolverScopes
{
    public function withTitle(string $title): static
    {
        return $this;
    }
}
