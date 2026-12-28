<?php

declare(strict_types=1);

namespace Tests\Tools;

use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Data\CreateDocumentData;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tools\PageReloads\PageReloadTree;

/**
 * The command that prints which events have each piece of a page read again.
 */
#[TestSubject(PageReloadTree::class)]
final class PageReloadTreeTest extends EngineTestCase
{
    use SeedsInbox;

    public function test_a_page_shows_the_events_it_names_to_the_browser(): void
    {
        $this->inboxWith($this->actingOwner());

        $tree = $this->treeOf('ChatFileEditsPage');

        $this->assertStringContainsString('ChatFileEditsPage  /chats/{inbox}/file-edits', $tree);
        $this->assertMatchesRegularExpression('/items\n.*FileChangeEvent  in one inbox/u', $tree);
        $this->assertMatchesRegularExpression('/dock\n.*DockItemEvent  in one inbox/u', $tree);
    }

    public function test_a_list_shows_the_events_of_its_records(): void
    {
        $this->actingOwner();

        $this->assertMatchesRegularExpression('/results\n.*TaskRecordEvent  everywhere/u', $this->treeOf('TasksIndexPage'));
    }

    public function test_a_page_of_a_record_is_read_with_the_newest_one_and_named_when_there_is_none(): void
    {
        $this->actingOwner();

        $this->assertStringContainsString(PageReloadTree::UNREAD_TITLE, $this->treeOf('DocumentShowPage'));

        $this->dispatch(new CreateDocumentCommand(CreateDocumentData::new('Guide', body: 'First.')));

        $tree = $this->treeOf('DocumentShowPage');

        $this->assertStringNotContainsString(PageReloadTree::UNREAD_TITLE, $tree);
        $this->assertMatchesRegularExpression('/text\n.*DocumentEvent  in one document/u', $tree);
    }

    public function test_a_card_shows_its_own_events_and_what_the_visit_wrote_is_taken_back(): void
    {
        $this->inboxWith($this->actingOwner());

        $before = DB::table('request_log_entries')->count();

        $this->assertMatchesRegularExpression('/integrations\n(.*\n)*?.*IntegrationAccountEvent/u', $this->treeOf('IntegrationsCard'));
        $this->assertSame($before, DB::table('request_log_entries')->count());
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
