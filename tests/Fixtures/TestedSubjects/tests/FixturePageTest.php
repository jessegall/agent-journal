<?php

declare(strict_types=1);

namespace Tests\Fixtures\TestedSubjects\tests;

use Inertia\Testing\AssertableInertia;
use Tests\Fixtures\TestedSubjects\src\Http\Pages\FixturePage;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * The test of the page.
 */
#[TestSubject(FixturePage::class)]
final class FixturePageTest extends EngineTestCase
{
    public function test_the_page_shows_its_title(): void
    {
        $this->get('/fixture')->assertInertia(static fn (AssertableInertia $page) => $page->has('title'));
    }
}
