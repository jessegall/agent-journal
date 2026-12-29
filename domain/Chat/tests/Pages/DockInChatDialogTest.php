<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Pages;

use App\Engine\Records\RecordReference;
use App\Engine\Shell\Models\Process;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\DialogReferenceData;
use Closure;
use Domain\Chat\Commands\CreateDockItem\CreateDockItemCommand;
use Domain\Chat\Http\Dialogs\DockInChatDialog;
use Domain\Chat\Tests\Support\SeedsDockItems;
use Domain\Core\Inboxes\Commands\ChangeInboxAccess\ChangeInboxAccessCommand;
use Domain\Core\Inboxes\Enums\InboxAccess;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DockInChatDialog::class)]
final class DockInChatDialogTest extends EngineTestCase
{
    use SeedsDockItems;
    use SeedsInbox;

    public function test_it_offers_the_newest_20_and_finds_the_60th_by_its_name(): void
    {
        $viewer = $this->actor();
        $oldest = $this->openInbox('Needle', [$viewer])->id;

        for ($number = 2; $number <= 60; $number++) {
            $this->travel(1)->seconds();
            $this->openInbox("Chat {$number}", [$viewer]);
        }

        $record = $this->bookmarkRecord();

        $this->assertOpens($record, fn (AssertableInertia $page) => $page
            ->has('dialog.groups.0.choices', 20)
            ->where('dialog.groups.0.choices.0.label', 'Chat 60')
            ->where('dialog.groups.0.choices.0.isChosen', true));

        $this->assertOpens($record, fn (AssertableInertia $page) => $page
            ->has('dialog.groups.0.choices', 1)
            ->where('dialog.groups.0.choices.0.value', $oldest), ['words' => 'need']);
    }

    public function test_it_offers_only_the_chats_the_viewer_writes_in(): void
    {
        $writable = $this->dockChat();
        $viewer = $this->current()->actor();
        $reading = $this->inboxWith($viewer, $this->newActor())->id;

        $this->dispatch(new ChangeInboxAccessCommand($reading, $viewer->actorId(), InboxAccess::Read));

        $this->assertOpens($this->bookmarkRecord(), fn (AssertableInertia $page) => $page
            ->has('dialog.groups.0.choices', 1)
            ->where('dialog.groups.0.choices.0.value', $writable));
    }

    public function test_it_is_not_found_for_a_record_that_cannot_be_docked(): void
    {
        $processId = $this->commandIn($this->workingChat(), 'toolu_1');

        $record = RecordReference::to(Process::class, $processId)->toText();

        $this->withExceptionHandling()->assertDialogNotFound('/files', self::dialogOf($record));
    }

    public function test_its_choice_docks_the_record_in_the_chat_and_names_it(): void
    {
        $chatId = $this->dockChat();
        $record = $this->bookmarkRecord();
        $url = ReaderActionAddress::withoutRecord(CreateDockItemCommand::class, ['record' => $record]);
        $notice = __('chat.dock_item.created_notice', ['chat' => 'Talk']);

        $this->from('/tasks')
            ->post($url, ['inbox' => $chatId])
            ->assertRedirect('/tasks')
            ->assertInertiaFlash('notice', $notice);

        $this->assertDatabaseHas('chat_dock_items', [
            'inbox_id' => $chatId,
            'record' => $record,
        ]);
    }

    /**
     * Opens the dialog for the record and checks what it shows.
     *
     * @param  string  $record
     * @param  Closure(AssertableInertia): mixed  $assert
     * @param  array<string, string>  $values  what the dialog sends with its read
     * @return void
     */
    private function assertOpens(string $record, Closure $assert, array $values = []): void
    {
        $this->assertDialog('/files', self::dialogOf($record), $assert, $values);
    }

    /**
     * The dialog of the record.
     */
    private static function dialogOf(string $record): DialogReferenceData
    {
        return DialogReferenceData::forRecord(DockInChatDialog::class, $record);
    }
}
