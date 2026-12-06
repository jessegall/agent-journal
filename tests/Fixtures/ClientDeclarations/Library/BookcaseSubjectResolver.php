<?php

declare(strict_types=1);

namespace Tests\Fixtures\ClientDeclarations\Library;

use App\Support\Resolver\AbstractResolver;


/**
 * Reads the fixture bookcase a record menu opens on.
 *
 * @extends AbstractResolver<BookcaseSubject>
 */
final class BookcaseSubjectResolver extends AbstractResolver
{
    protected function resolveValue(): BookcaseSubject
    {
        return new BookcaseSubject('bookcase-1');
    }
}
