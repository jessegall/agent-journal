<?php

declare(strict_types=1);

namespace Tests\Fixtures\TestedSubjects\tests;

use Inertia\Testing\AssertableInertia;

/**
 * Reads a card on a page.
 */
trait ReadsCards
{
    /**
     * Asserts that the page at the address holds a card.
     */
    private function readCard(string $address): void
    {
        $this->get($address)->assertInertia(static fn (AssertableInertia $page) => $page->has('card'));
    }
}
