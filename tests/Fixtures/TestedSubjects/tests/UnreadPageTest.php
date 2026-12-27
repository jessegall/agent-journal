<?php

declare(strict_types=1);

namespace Tests\Fixtures\TestedSubjects\tests;

use Tests\Fixtures\TestedSubjects\src\Http\Pages\UnreadPage;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * Opens the page and looks at nothing on it.
 */
#[TestSubject(UnreadPage::class)]
final class UnreadPageTest extends EngineTestCase
{
    public function test_the_page_opens(): void
    {
        $this->get('/unread')->assertOk();
    }
}
