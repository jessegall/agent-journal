<?php

declare(strict_types=1);

namespace Tests\Fixtures\TestedSubjects\tests;

use Tests\Fixtures\TestedSubjects\src\Http\Pages\CardPage;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * Reads the page through a helper.
 */
#[TestSubject(CardPage::class)]
final class CardPageTest extends EngineTestCase
{
    use ReadsCards;

    public function test_the_page_shows_its_card(): void
    {
        $this->readCard('/cards');
    }
}
