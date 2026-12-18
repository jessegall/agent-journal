<?php

declare(strict_types=1);

namespace Tests\Fixtures\BlankStrings\Domain\Shelves\Tests;

/**
 * A test of a domain, which may compare with a blank string.
 */
final class ShelfTest
{
    public function test_a_new_shelf_has_no_label(): void
    {
        $label = '';

        assert($label === '');
    }
}
