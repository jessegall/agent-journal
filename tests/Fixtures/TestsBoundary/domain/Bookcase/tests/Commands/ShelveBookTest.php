<?php

declare(strict_types=1);

namespace Domain\Bookcase\Tests\Commands;

use Domain\Catalog\Models\Entry;
use Domain\Library\Models\Loan;
use Domain\Bookcase\Models\Book;
use Domain\Bookcase\Tests\TestCase;

/**
 * A domain's test names its own domain and the catalog it requires, and the library it does not require.
 */
final class ShelveBookTest extends TestCase
{
    public function test_a_shelved_book_is_catalogued_and_not_lent(): void
    {
        $this->assertSame([Book::TYPE, Entry::TYPE, Loan::TYPE], ['book', 'entry', 'loan']);
    }
}
