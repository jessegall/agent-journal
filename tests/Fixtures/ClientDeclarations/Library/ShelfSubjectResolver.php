<?php

declare(strict_types=1);

namespace Tests\Fixtures\ClientDeclarations\Library;

use App\Http\Pages\Resolver;

/**
 * Reads the fixture shelf a record menu opens on.
 *
 * @extends Resolver<ShelfSubject>
 */
final class ShelfSubjectResolver extends Resolver
{
    public function resolve(): ShelfSubject
    {
        return new ShelfSubject('shelf-1');
    }
}
