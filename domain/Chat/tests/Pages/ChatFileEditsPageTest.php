<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Pages;

use App\Engine\Drivers\Data\FileChangeData;
use App\Engine\Drivers\Data\FileChangeEntryData;
use App\Engine\Drivers\Enums\FileChangeType;
use App\Engine\Sessions\Commands\RecordFileChanges\RecordFileChangesCommand;
use App\Engine\Sessions\Data\RecordFileChangesData;
use App\Http\Screens\Attributes\ChildScreen;
use Domain\Chat\Http\Pages\ChatFileEditsPage;
use Domain\Chat\Tests\Support\SeedsToolCalls;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\PageTest;
use Tests\Support\EngineTestCase;

#[PageTest(ChatFileEditsPage::class)]
final class ChatFileEditsPageTest extends EngineTestCase
{
    use SeedsToolCalls;

    public function test_the_file_edits_panel_lists_each_changed_file_with_its_lines(): void
    {
        $actor = $this->actor();
        $chat = $this->domain(InboxesApi::class)->create(label: 'Talk', members: [$actor]);
        $runId = $this->startChatRun($actor, $chat->id);

        $entries = [
            FileChangeEntryData::from([
                'type' => FileChangeEntryData::KEPT,
                'text' => 'kept',
            ]),
            FileChangeEntryData::from([
                'type' => FileChangeEntryData::REMOVED,
                'text' => 'old line',
            ]),
            FileChangeEntryData::from([
                'type' => FileChangeEntryData::ADDED,
                'text' => 'new line',
            ]),
        ];

        $changes = [new FileChangeData('notes.md', FileChangeType::Update, 1, 1, $entries)];

        $this->dispatch(new RecordFileChangesCommand($runId, RecordFileChangesData::new($changes)));

        $this->get(
            route('chats.file-edits', ['inbox' => $chat->id]),
        )->assertInertia(fn (AssertableInertia $page) => $page
            ->where('layout.panel.openKey', ChildScreen::of(ChatFileEditsPage::class)->key)
            ->where('layout.panel.menu.key', 'panel')
            ->where('layout.panel.menu.groups.0.items.0.action.page.href', route('chats.show', ['inbox' => $chat->id]))
            ->has('items', 1)
            ->where('items.0.change.path', 'notes.md')
            ->where('items.0.change.added', 1)
            ->where('items.0.change.removed', 1)
            ->where('items.0.change.entries.1.type', FileChangeEntryData::REMOVED));
    }
}
