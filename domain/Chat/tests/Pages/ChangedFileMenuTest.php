<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Pages;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Data\FileChangeData;
use App\Engine\Drivers\Data\FileChangeEntryData;
use App\Engine\Drivers\Enums\FileChangeType;
use App\Engine\Options\Option;
use App\Engine\Sessions\Commands\RecordFileChanges\RecordFileChangesCommand;
use App\Engine\Sessions\Data\RecordFileChangesData;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Http\Menus\ContextMenuRegistry;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\MenuRequest;
use Domain\Chat\Http\Menus\ChangedFileMenu;
use Domain\Chat\Tests\Support\SeedsToolCalls;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\InboxesApi;

#[Tests(ChangedFileMenu::class)]
final class ChangedFileMenuTest extends EngineTestCase
{
    use SeedsToolCalls;

    public function test_a_short_change_offers_copy_path_alone(): void
    {
        $actor = $this->actor();
        [$chatId, $changeId] = $this->changeOf($actor, ChangedFileMenu::SHOWN_LINES);

        $items = $this->open("{$chatId}:{$changeId}", $actor)->get()->toArray()['groups'][0]['items'];

        $this->assertSame(['copy-path'], array_column($items, 'key'));
        $this->assertSame('notes.md', $items[0]['action']['text']);
    }

    public function test_a_long_change_offers_show_all_while_collapsed_and_show_fewer_while_expanded(): void
    {
        $actor = $this->actor();
        [$chatId, $changeId] = $this->changeOf($actor, ChangedFileMenu::SHOWN_LINES + 1);

        $items = $this->open("{$chatId}:{$changeId}", $actor)->get()->toArray()['groups'][0]['items'];

        $this->assertSame(['copy-path', 'show-all', 'show-fewer'], array_column($items, 'key'));
        $this->assertSame(['collapsed', 'expanded'], [$items[1]['display'], $items[2]['display']]);
        $this->assertSame([true, false], [$items[1]['action']['isExpanded'], $items[2]['action']['isExpanded']]);
    }

    public function test_a_change_in_a_chat_the_viewer_is_not_in_gives_its_menu(): void
    {
        $actor = $this->actor();
        [$chatId, $changeId] = $this->changeOf($actor, 2);

        $this->assertTrue($this->open("{$chatId}:{$changeId}", $this->newActor())->isDefined());
    }

    /**
     * A chat of the actor whose agent changed one file with the number of lines, and the id of that change.
     *
     * @param  Actor  $actor
     * @param  int  $lines
     * @return array{0: string, 1: string}
     */
    private function changeOf(Actor $actor, int $lines): array
    {
        $chat = $this->domain(InboxesApi::class)->create(CreateInboxData::from(['label' => 'Talk']), [$actor]);
        $runId = $this->startChatRun($actor, $chat->id);

        $entries = array_map(static fn (int $line): FileChangeEntryData => FileChangeEntryData::from([
            'type' => FileChangeEntryData::ADDED,
            'text' => "line {$line}",
        ]), range(1, $lines));

        $changes = [new FileChangeData('notes.md', FileChangeType::Update, $lines, 0, $entries)];

        $this->dispatch(new RecordFileChangesCommand($runId, RecordFileChangesData::from(['changes' => $changes])));

        $changeId = $this->get(route('chats.file-edits', ['inbox' => $chat->id]))->inertiaProps('items.0.key');

        return [
            $chat->id,
            $changeId,
        ];
    }

    /**
     * The menu of the change, as the actor opens it.
     *
     * @param  string  $subject
     * @param  Actor  $actor
     * @return Option<MenuData>
     */
    private function open(string $subject, Actor $actor): Option
    {
        $request = MenuRequest::from(['key' => ChangedFileMenu::KEY, 'subject' => $subject, 'actor' => $actor]);

        return $this->app->make(ContextMenuRegistry::class)->open($request);
    }
}
