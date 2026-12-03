<?php

declare(strict_types=1);

namespace Tests\Architecture;

use PHPUnit\Framework\TestCase;
use Tests\Architecture\Support\PageTexts;

/**
 * A layout and a page drawn on the list page layout take every text they show from the page object the server sends:
 * the frontend writes no wording of its own there (Pages are configured by the backend).
 */
final class PageTextsTest extends TestCase
{
    public function test_a_layout_or_list_page_that_writes_its_own_words_is_caught_and_partials_are_not(): void
    {
        $faults = new PageTexts(dirname(__DIR__).'/Fixtures/PageTexts')->faults();

        $this->assertSame(
            [
                'domain/Notes/resources/js/pages/notes/Index.vue:7 writes "Nothing chosen yet"',
                'resources/js/layouts/CardLayout.vue:2 writes "Every card"',
            ],
            $faults,
        );
    }

    public function test_no_layout_or_list_page_of_the_project_writes_its_own_words(): void
    {
        $this->assertSame([], new PageTexts(dirname(__DIR__, 2))->faults());
    }
}
