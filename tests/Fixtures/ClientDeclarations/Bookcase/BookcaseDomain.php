<?php

declare(strict_types=1);

namespace Tests\Fixtures\ClientDeclarations\Bookcase;

use App\Domains\Domain;

/**
 * A fixture domain for page props; the tests declare its pages and sections themselves.
 */
final class BookcaseDomain extends Domain
{
    public function description(): string
    {
        return 'A fixture domain whose pages test the page props.';
    }

    public function requires(): array
    {
        return [];
    }
}
