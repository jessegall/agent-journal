<?php

declare(strict_types=1);

namespace Tests\Fixtures\ClientDeclarations\Library;

use App\Http\Pages\Resolver;

/**
 * Reads the fixture bookcase a record menu opens on.
 *
 * @extends Resolver<BookcaseSubject>
 */
final class BookcaseSubjectResolver extends Resolver
{
    protected function resolveValue(): BookcaseSubject
    {
        return new BookcaseSubject('bookcase-1');
    }
}
