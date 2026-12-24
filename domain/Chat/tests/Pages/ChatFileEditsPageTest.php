<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Pages;

use App\Drivers\Claude\TerminalDriver;
use App\Engine\Drivers\Data\FileChangeData;
use App\Engine\Drivers\Data\FileChangeEntryData;
use App\Engine\Drivers\Enums\FileChangeType;
use App\Engine\Sessions\Commands\RecordFileChanges\RecordFileChangesCommand;
use App\Engine\Sessions\Data\RecordFileChangesData;
use App\Engine\Sessions\Events\FileChangesRecorded;
use App\Http\Live\LiveGroup;
use App\Http\Screens\Attributes\ChildScreen;
use Domain\Chat\Http\Pages\ChatFileEditsPage;
use Domain\Chat\Tests\Support\SeedsToolCalls;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Tests\Support\RecordsNativeChildren;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Inertia\Testing\AssertableInertia;
use Inertia\Testing\ReloadRequest;
use Tests\Support\Attributes\PageTest;
use Tests\Support\EngineTestCase;
use Tests\Support\TimeLimits\TimeLimit;

#[PageTest(ChatFileEditsPage::class)]
final class ChatFileEditsPageTest extends EngineTestCase
{
    use RecordsNativeChildren;
    use SeedsToolCalls;

    public function test_the_panel_sends_only_the_requested_files_lines_on_a_partial_reload(): void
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

        $changes = [
            new FileChangeData('notes.md', FileChangeType::Update, 1, 1, $entries),
            new FileChangeData('other.md', FileChangeType::Update, 1, 1, $entries),
        ];

        $this->dispatch(new RecordFileChangesCommand($runId, RecordFileChangesData::new($changes)));

        $address = ['inbox' => $chat->id];
        $response = $this->get(route('chats.file-edits', $address));
        $response->assertInertia(fn (AssertableInertia $page) => $page
            ->where('panel.openKey', ChildScreen::of(ChatFileEditsPage::class)->key)
            ->where('panel.menu.key', 'panel')
            ->where('panel.menu.groups.0.items.0.action.page.href', route('chats.show', ['inbox' => $chat->id]))
            ->has('items', 2)
            ->where('items.0.added', 1)
            ->where('items.0.removed', 1)
            ->missing('items.0.edits')
            ->missing('fileEditDetails'));

        $file = $response->inertiaProps('items.0');
        $address['fileEdits'] = $file['editKey'].',missing';
        $page = $response->viewData('page');
        $reload = new ReloadRequest(
            route('chats.file-edits', $address),
            $page['component'],
            $page['version'],
            only: 'fileEditDetails',
        );
        $reload()->assertInertia(fn (AssertableInertia $page) => $page
            ->missing('items')
            ->has('fileEditDetails', 1)
            ->where('fileEditDetails.0.path', $file['path'])
            ->where('fileEditDetails.0.editKey', $file['editKey'])
            ->where('fileEditDetails.0.edits.0.entries.1.type', FileChangeEntryData::REMOVED));
    }

    public function test_the_panel_groups_repeated_edits_and_puts_the_newest_change_first(): void
    {
        $actor = $this->actor();
        $chat = $this->domain(InboxesApi::class)->create(label: 'Talk', members: [$actor]);
        $runId = $this->startChatRun($actor, $chat->id);

        $paths = [
            self::RUN_FOLDER.'/first.md',
            '/private/tmp/scratchpad/source.html',
            self::RUN_FOLDER.'/.journal/localhost/chats/memory.md',
            'second.md',
            self::RUN_FOLDER.'/.claude/worktrees/menus/src/third.md',
            self::RUN_FOLDER.'/first.md',
        ];

        foreach ($paths as $path) {
            $this->travel(1)->seconds();

            $change = new FileChangeData($path, FileChangeType::Update, 1, 0, []);

            $this->dispatch(new RecordFileChangesCommand($runId, RecordFileChangesData::new([$change])));
        }

        $address = ['inbox' => $chat->id];
        $response = $this->get(route('chats.file-edits', $address));
        $response->assertInertia(fn (AssertableInertia $page) => $page
            ->has('items', 3)
            ->where('items.0.path', 'first.md')
            ->where('items.0.added', 2)
            ->missing('items.0.edits')
            ->where('items.1.displayPath', 'src/third.md')
            ->where('items.2.path', 'second.md'));

        $address['fileEdits'] = $response->inertiaProps('items.0.editKey');
        $page = $response->viewData('page');
        $reload = new ReloadRequest(
            route('chats.file-edits', $address),
            $page['component'],
            $page['version'],
            only: 'fileEditDetails',
        );
        $reload()->assertInertia(fn (AssertableInertia $page) => $page
            ->where('fileEditDetails.0.path', 'first.md')
            ->has('fileEditDetails.0.edits', 2));
    }

    public function test_the_panel_says_when_a_file_changed_and_is_read_again_with_each_edit_in_its_chat(): void
    {
        $this->freezeSecond();

        $actor = $this->actor();
        $chat = $this->domain(InboxesApi::class)->create(label: 'Talk', members: [$actor]);
        $runId = $this->startChatRun($actor, $chat->id);
        $change = new FileChangeData('notes.md', FileChangeType::Update, 1, 0, []);

        $this->dispatch(new RecordFileChangesCommand($runId, RecordFileChangesData::new([$change])));

        $response = $this->get(route('chats.file-edits', ['inbox' => $chat->id]));
        $response->assertInertia(fn (AssertableInertia $page) => $page
            ->where('items.0.editedAt', now()->toIso8601String()));

        $event = new FileChangesRecorded($runId, $actor->actorId(), InboxSubject::of($chat->id), $actor->actorId());
        $listeners = json_encode($response->viewData('page')['liveProps']['items'], JSON_THROW_ON_ERROR);
        $heard = array_filter(
            LiveGroup::broadcastNamesOf($event),
            static fn (string $name): bool => str_contains($listeners, json_encode(".{$name}", JSON_THROW_ON_ERROR)),
        );

        $this->assertCount(1, $heard);
    }

    public function test_a_file_a_subagent_changed_while_a_command_of_the_agent_ran_is_not_the_agents(): void
    {
        $actor = $this->actor();
        $host = $this->host();
        $chat = $this->domain(InboxesApi::class)->create(label: 'Talk', members: [$actor, $host]);
        $runId = $this->startChatRun($host, $chat->id, driver: TerminalDriver::class);

        $this->play($runId, 'claude', 'subagent start');
        $this->play($runId, 'claude', 'shell command');
        $this->writeFile($runId, self::RUN_FOLDER.'/subagent.md');

        $found = [
            new FileChangeData('subagent.md', FileChangeType::Update, 1, 0, []),
            new FileChangeData('command.md', FileChangeType::Update, 2, 0, []),
        ];

        $this->dispatch(new RecordFileChangesCommand($runId, RecordFileChangesData::new($found, 'toolu-redacted')));

        $this->get(route('chats.file-edits', ['inbox' => $chat->id]))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->has('items', 1)
                ->where('items.0.path', 'command.md'));
    }

    public function test_a_change_in_the_worktree_of_a_subagent_shows_only_while_that_subagent_runs(): void
    {
        $actor = $this->actor();
        $host = $this->host();
        $chat = $this->domain(InboxesApi::class)->create(label: 'Talk', members: [$actor, $host]);
        $runId = $this->startChatRun($host, $chat->id, driver: TerminalDriver::class);
        $worktrees = self::RUN_FOLDER.'/.claude/worktrees';

        $this->play($runId, 'claude', 'subagent start', 'a1b2');

        $changes = [
            new FileChangeData('app/current.md', FileChangeType::Update, 1, 0, []),
            new FileChangeData("{$worktrees}/agent-a1b2/app/live.md", FileChangeType::Update, 1, 0, []),
            new FileChangeData('.claude/worktrees/agent-c3d4/app/gone.md', FileChangeType::Update, 1, 0, []),
        ];

        foreach ($changes as $change) {
            $this->travel(1)->seconds();

            $this->dispatch(new RecordFileChangesCommand($runId, RecordFileChangesData::new([$change])));
        }

        $this->get(route('chats.file-edits', ['inbox' => $chat->id]))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->has('items', 2)
                ->where('items.0.displayPath', 'app/live.md')
                ->where('items.1.path', 'app/current.md'));

        $this->play($runId, 'claude', 'subagent stop', 'a1b2');

        $this->get(route('chats.file-edits', ['inbox' => $chat->id]))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->has('items', 1)
                ->where('items.0.path', 'app/current.md'));
    }

    public function test_the_context_a_subagent_reports_is_not_that_of_the_agent(): void
    {
        $actor = $this->actor();
        $host = $this->host();
        $chat = $this->domain(InboxesApi::class)->create(label: 'Talk', members: [$actor, $host]);
        $runId = $this->startChatRun($host, $chat->id, driver: TerminalDriver::class);

        $this->play($runId, 'claude', 'shell command', changes: ['journal_context_percent' => 20]);
        $this->play($runId, 'claude', 'subagent start');
        $this->play($runId, 'claude', 'subagent tool call', changes: ['journal_context_percent' => 90]);

        $this->assertDatabaseHas('driver_runs', ['id' => $runId, 'context_percent' => 20]);
    }

    #[TimeLimit(seconds: 5, reason: 'Replays native subagent hooks and renders both file views.')]
    public function test_what_a_native_subagent_changed_shows_only_at_the_subagent(): void
    {
        $actor = $this->actor();
        $host = $this->host();
        $chat = $this->domain(InboxesApi::class)->create(label: 'Talk', members: [$actor, $host]);
        $runId = $this->startChatRun($host, $chat->id, driver: TerminalDriver::class);
        $byHost = new FileChangeData(self::RUN_FOLDER.'/shared.md', FileChangeType::Update, 3, 0, []);

        $this->play($runId, 'claude', 'subagent start');
        $this->dispatch(new RecordFileChangesCommand($runId, RecordFileChangesData::new([$byHost])));

        $this->writeFile($runId, self::RUN_FOLDER.'/shared.md');
        $this->writeFile($runId, self::RUN_FOLDER.'/subagent.md');

        $hostPage = $this->get(route('chats.file-edits', ['inbox' => $chat->id]));
        $hostPage->assertInertia(fn (AssertableInertia $page) => $page
            ->has('items', 1)
            ->where('items.0.path', 'shared.md')
            ->where('items.0.added', 3));

        $address = [
            'inbox' => $chat->id,
            'record' => $this->newestSubagentIn($chat->id)->id,
        ];

        $response = $this->get(route('chats.subagents.files', $address));
        $response->assertInertia(fn (AssertableInertia $page) => $page
            ->has('subagentFiles', 2)
            ->where('subagentFiles.1.path', 'shared.md')
            ->where('subagentFiles.1.added', 1)
            ->missing('subagentFiles.1.edits')
            ->missing('fileEditDetails'));

        $key = $response->inertiaProps('subagentFiles.1.editKey');
        $hostKey = $hostPage->inertiaProps('items.0.editKey');
        $address['fileEdits'] = $key.','.$hostKey;
        $page = $response->viewData('page');
        $reload = new ReloadRequest(
            route('chats.subagents.files', $address),
            $page['component'],
            $page['version'],
            only: 'fileEditDetails',
        );
        $reload()->assertInertia(fn (AssertableInertia $page) => $page
            ->has('fileEditDetails', 1)
            ->where('fileEditDetails.0.editKey', $key)
            ->where('fileEditDetails.0.path', 'shared.md')
            ->has('fileEditDetails.0.edits.0.entries', 1));
    }
}
