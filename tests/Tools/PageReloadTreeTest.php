<?php

declare(strict_types=1);

namespace Tests\Tools;

use Illuminate\Support\Facades\Artisan;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;
use Tools\PageReloads\PageReloadTree;

/**
 * The command that prints which events have each piece of a page read again.
 */
#[Tests(PageReloadTree::class)]
final class PageReloadTreeTest extends EngineTestCase
{
    public function test_a_page_shows_the_events_of_its_attributes_and_of_its_code(): void
    {
        $tree = $this->treeOf('ChatFileEditsPage');

        $this->assertStringContainsString('ChatFileEditsPage  /chats/{inbox}/file-edits', $tree);
        $this->assertMatchesRegularExpression('/items\n.*FileChangeEvent  here/u', $tree);
        $this->assertMatchesRegularExpression('/dock\n.*DockItemEvent  here\n.*events of the records it shows  here/u', $tree);
    }

    public function test_a_list_shows_the_events_of_its_records(): void
    {
        $this->assertMatchesRegularExpression('/results\n.*TaskEvent  everywhere/u', $this->treeOf('TasksIndexPage'));
    }

    /**
     * What the command prints for the page.
     */
    private function treeOf(string $page): string
    {
        Artisan::call('pages:reloads', ['page' => $page]);

        return Artisan::output();
    }
}
