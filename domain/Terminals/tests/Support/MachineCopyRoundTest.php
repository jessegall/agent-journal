<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Support;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Drivers\CleanUp\AgentCleaner;
use App\Engine\Drivers\CleanUp\Exceptions\CleanUpRefused;
use App\Engine\Drivers\CleanUp\Reasons\CopyUnread;
use App\Engine\Drivers\CleanUp\Reasons\LooseFileReason;
use App\Engine\Drivers\CleanUp\Reasons\UnmergedCommitReason;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Http\Menus\ContextMenuRegistry;
use App\Http\Menus\MenuRequest;
use App\Mcp\JournalServer;
use Domain\Core\Agents\Commands\CleanUpAgent\CleanUpAgentCommand;
use Domain\Core\Agents\Commands\DeleteAgent\DeleteAgentCommand;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Data\CleanUpAgentData;
use Domain\Core\Agents\Data\DeleteAgentData;
use Domain\Core\Agents\Events\AgentNoticeHeld;
use Domain\Core\Agents\Http\Menus\StartedAgentMenu;
use Domain\Core\Agents\Mcp\Tools\CleanUpAgentTool;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Notifications\Models\Notification;
use Domain\Terminals\Commands\DisconnectTerminalChat\DisconnectTerminalChatCommand;
use Domain\Terminals\Data\CopyStateData;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Support\MachineCopyLog;
use Domain\Terminals\Support\MachineCopyRound;
use Domain\Terminals\Tests\Concerns\DispatchesLocalAgents;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;
use Laravel\Mcp\Server\Testing\TestResponse;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(MachineCopyRound::class)]
final class MachineCopyRoundTest extends EngineTestCase
{
    use DispatchesLocalAgents;

    private const string TOKEN = 'a-terminal-token';

    private const string HEAD = '0123456789abcdef0123456789abcdef01234567';

    private TerminalChat|null $parent = null;

    public function test_a_machine_looks_at_the_copy_of_a_child_that_stopped_once_in_a_while(): void
    {
        $child = $this->stoppedWriter();
        $branch = $child->copy_branch->get();

        $this->assertSame([], $this->round($branch)['copiesToRead']);

        $this->travel(6)->minutes();
        $this->assertSame([$branch], $this->round($branch, 'journal/unknown-abc123')['copiesToRead']);

        $this->sendState($branch);
        $this->assertSame([], $this->round($branch)['copiesToRead']);

        $this->travel(11)->minutes();
        $this->assertSame([$branch], $this->round($branch)['copiesToRead']);
    }

    public function test_with_more_copies_than_one_round_reads_those_not_looked_at_come_first(): void
    {
        $child = $this->stoppedWriter();
        $names = array_map(static fn (int $number): string => "journal/copy-{$number}", range(1, 12));
        $chats = new Collection(array_fill_keys($names, $child->refresh()));
        $log = $this->app->make(MachineCopyLog::class);

        $this->travel(6)->minutes();

        $round = $this->app->make(MachineCopyRound::class);
        $first = $round->pendingBranches($chats);

        $this->assertSame(array_slice($names, 0, 10), $first);

        $state = CopyStateData::from([
            'head' => self::HEAD,
            'files' => [],
            'fileCount' => 0,
            'commits' => [],
            'commitCount' => 0,
        ]);

        foreach ($first as $branch) {
            $log->noteState($branch, $state);
        }

        $this->travel(11)->minutes();

        $second = $round->pendingBranches($chats);

        $this->assertSame(array_slice($names, 10), array_slice($second, 0, 2));
        $this->assertCount(10, $second);
    }

    public function test_a_copy_names_every_reason_that_keeps_it(): void
    {
        $child = $this->stoppedWriter();
        $branch = $child->copy_branch->get();

        $this->assertEquals([new CopyUnread()], $this->statusFor($child));

        $this->sendState($branch, ['notes.txt', 'work.txt'], ['abc123 Second step', 'def456 First step']);
        $reasons = $this->statusFor($child);

        $this->assertInstanceOf(LooseFileReason::class, $reasons[0]);
        $this->assertInstanceOf(UnmergedCommitReason::class, $reasons[1]);
        $this->assertStringContainsString('notes.txt, work.txt', $reasons[0]->text());
        $this->assertStringContainsString('Second step', $reasons[1]->text());

        [$loose, $unmerged] = $this->statusFor($child, ['notes.txt']);
        $this->assertStringNotContainsString('notes.txt', $loose->text());
        $this->assertInstanceOf(UnmergedCommitReason::class, $unmerged);

        $this->assertCount(1, $this->statusFor($child, ['notes.txt', 'work.txt']));

        $this->travel(21)->minutes();
        $this->assertEquals([new CopyUnread()], $this->statusFor($child));
    }

    public function test_the_machine_removes_a_copy_that_was_cleaned_up_until_it_says_so(): void
    {
        $child = $this->stoppedWriter();
        $branch = $child->copy_branch->get();

        $this->travel(6)->minutes();
        $this->sendState($branch, ['lingering.txt']);

        $cleaner = $this->app->make(AgentCleaner::class);

        $cleaner->cleanUp($child->agent_actor_id, ['lingering.txt']);

        $removal = ['branch' => $branch, 'head' => self::HEAD, 'files' => ['lingering.txt'], 'isForced' => false];

        $this->assertSame([$removal], $this->round($branch)['copyRemovals']);
        $this->assertSame([$removal], $this->round($branch)['copyRemovals']);

        $this->send(['removedCopy' => $branch, 'changes' => '/home/ada/kept.patch']);
        $this->assertSame([], $this->round()['copyRemovals']);
    }

    public function test_a_copy_that_is_gone_keeps_nobody_waiting_until_the_machine_has_a_new_one(): void
    {
        $child = $this->stoppedWriter();
        $branch = $child->copy_branch->get();

        $this->send(['removedCopy' => $branch]);
        $this->travel(1)->day();
        $this->assertSame([], $this->statusFor($child));

        $this->round($branch);
        $this->assertEquals([new CopyUnread()], $this->statusFor($child));
    }

    public function test_the_room_a_copy_takes_is_told_until_the_copy_is_gone(): void
    {
        $child = $this->stoppedWriter();
        $branch = $child->copy_branch->get();
        $agent = Agent::query()->forActorId($child->agent_actor_id)->sole();

        $this->sendState($branch, fields: ['bytes' => 4096]);
        $this->assertSame(4096, $agent->refresh()->copy_bytes->get());

        $this->sendState($branch);
        $this->assertSame(4096, $agent->refresh()->copy_bytes->get());

        $this->send(['removedCopy' => $branch]);
        $this->assertTrue($agent->refresh()->copy_bytes->isEmpty());
    }

    public function test_a_copy_that_holds_something_new_is_not_removed_and_only_force_takes_it(): void
    {
        $child = $this->stoppedWriter();
        $branch = $child->copy_branch->get();
        $cleaner = $this->app->make(AgentCleaner::class);

        $this->sendState($branch);
        $cleaner->cleanUp($child->agent_actor_id);

        $this->sendState($branch, commits: ['abc123 Late work'], fields: ['kept' => 1]);
        $this->assertSame([], $this->round($branch)['copyRemovals']);

        $cleaner->forceCleanUp($child->agent_actor_id);
        $this->assertTrue($this->round($branch)['copyRemovals'][0]['isForced']);

        $this->sendState($branch, commits: ['abc123 Late work']);
        $this->assertCount(1, $this->round($branch)['copyRemovals']);

        $this->expectException(CleanUpRefused::class);
        $cleaner->cleanUp($child->agent_actor_id);
    }

    public function test_the_copy_of_a_dismissed_child_goes_by_itself_unless_something_keeps_it(): void
    {
        $child = $this->stoppedWriter();
        $branch = $child->copy_branch->get();

        $this->travel(6)->minutes();
        $this->sendState($branch, ['work.txt']);

        $this->dismissAgentOf($child);
        $this->assertSame([], $this->round($branch)['copyRemovals']);

        $this->sendState($branch);
        $this->assertSame($branch, $this->round($branch)['copyRemovals'][0]['branch']);
    }

    public function test_the_copy_of_a_deleted_child_goes_though_its_machine_comes_only_once_an_hour(): void
    {
        $child = $this->stoppedWriter();
        $branch = $child->copy_branch->get();

        $this->deleteAgentOf($child);
        $this->travel(6)->minutes();
        $this->assertSame([$branch], $this->round($branch)['copiesToRead']);
        $this->sendState($branch);

        $this->travel(61)->minutes();

        $this->assertSame($branch, $this->round($branch)['copyRemovals'][0]['branch']);
    }

    public function test_the_copy_of_a_deleted_child_with_work_stays_and_cleanup_names_it(): void
    {
        $child = $this->stoppedWriter();
        $branch = $child->copy_branch->get();
        $name = $this->app->make(ActorNameReader::class)->nameOf($child->agent_actor_id);

        $this->deleteAgentOf($child);
        $this->travel(6)->minutes();
        $this->sendState($branch, commits: ['abc123 Own work']);
        $this->travel(61)->minutes();

        $this->assertSame([], $this->round($branch)['copyRemovals']);
        $this->assertCleanupNotes(__('projects.pages.unused_files.kept_copies', ['agents' => $name]));

        $this->send(['removedCopy' => $branch]);

        $this->assertCleanupNotes(null);
    }

    public function test_a_child_that_works_again_keeps_its_copy_and_force_waits_until_it_stopped(): void
    {
        $child = $this->stoppedWriter();
        $branch = $child->copy_branch->get();
        $chat = TerminalChat::query()->whereKey($child->id);
        $cleaner = $this->app->make(AgentCleaner::class);

        $this->sendState($branch);
        $cleaner->cleanUp($child->agent_actor_id);

        $chat->clone()->update(['is_connected' => true]);
        $this->assertSame([], $this->round($branch)['copyRemovals']);

        $chat->clone()->update(['is_connected' => false]);
        $this->assertSame([], $this->round($branch)['copyRemovals']);

        $cleaner->forceCleanUp($child->agent_actor_id);

        $chat->clone()->update(['is_connected' => true]);
        $this->assertSame([], $this->round($branch)['copyRemovals']);

        $chat->clone()->update(['is_connected' => false]);
        $this->assertCount(1, $this->round($branch)['copyRemovals']);
    }

    #[WritesRecords('a terminal of another user on the same machine')]
    public function test_the_terminal_of_another_user_neither_reads_nor_changes_a_copy(): void
    {
        $child = $this->stoppedWriter();
        $branch = $child->copy_branch->get();

        $this->travel(6)->minutes();
        TerminalChat::query()->whereKey($child->id)->update(['owner_id' => $this->newActor()->actorId()]);

        $this->sendState($branch);

        $this->assertSame([], $this->round($branch)['copiesToRead']);
        $this->assertEquals([new CopyUnread()], $this->statusFor($child));
    }

    public function test_a_clean_up_of_a_copy_nobody_looked_at_is_noted_and_goes_without_a_second_call(): void
    {
        [$parent, $child] = $this->doneWriter();
        $branch = $child->copy_branch->get();
        $other = $this->doneWriter()[1]->copy_branch->get();

        $this->cleanUpBy($parent, $child)->assertHasNoErrors()->assertSee(__('terminals.copies.wished'));

        $this->assertSame([$branch], $this->minuteRound()['copiesToRead']);
        $this->assertSame([$branch], $this->send(['running' => ''])['copiesToRead']);
        $this->assertFalse($this->agentOf($child)->is_dismissed);

        $this->sendState($branch);

        $round = $this->minuteRound();

        $this->assertSame([], $round['copiesToRead']);
        $this->assertSame([$branch], array_column($round['copyRemovals'], 'branch'));
        $this->assertNotSame($other, $branch);
        $this->assertTrue($this->agentOf($child)->is_dismissed);

        $this->send(['removedCopy' => $branch]);
        $this->assertSame([], $this->minuteRound()['copyRemovals']);
    }

    public function test_a_copy_with_a_commit_merged_nowhere_stays_and_who_asked_hears_it_once(): void
    {
        [$parent, $child] = $this->doneWriter();
        $branch = $child->copy_branch->get();

        $this->cleanUpBy($parent, $child)->assertHasNoErrors();

        $told = new Collection();

        Event::listen(AgentNoticeHeld::class, $told->push(...));

        $this->sendState($branch, commits: ['abc123 Own work']);
        $this->sendState($branch, commits: ['abc123 Own work']);

        $this->assertCount(1, $told);
        $this->assertSame($parent->agent_actor_id, $told->sole()->actorId);
        $this->assertStringContainsString('Own work', $told->sole()->text);
        $this->assertSame([], $this->minuteRound()['copiesToRead']);
        $this->assertSame([], $this->minuteRound()['copyRemovals']);
        $this->assertFalse($this->agentOf($child)->is_dismissed);
    }

    public function test_a_clean_up_after_a_merge_asks_the_machine_anew_and_the_copy_goes(): void
    {
        [$parent, $child] = $this->doneWriter();
        $branch = $child->copy_branch->get();

        $this->sendState($branch, commits: ['abc123 Own work']);

        $this->cleanUpBy($parent, $child)->assertHasNoErrors()->assertSee(__('terminals.copies.wished'));
        $this->cleanUpBy($parent, $child)->assertHasNoErrors()->assertSee(__('terminals.copies.wished'));
        $this->assertSame([$branch], $this->minuteRound()['copiesToRead']);

        $this->sendState($branch);

        $this->assertSame([$branch], array_column($this->minuteRound()['copyRemovals'], 'branch'));
        $this->assertTrue($this->agentOf($child)->is_dismissed);
    }

    public function test_a_user_who_asked_gets_a_notification_of_what_keeps_the_copy(): void
    {
        [, $child] = $this->doneWriter();
        $userId = $child->owner_id;
        $user = $this->app->make(ActorResolver::class)->actorOf($userId);
        $request = new MenuRequest(StartedAgentMenu::KEY, $this->agentOf($child)->id, $user);
        $items = $this->app->make(ContextMenuRegistry::class)->open($request)->get()->toArray()['groups'][0]['items'];
        $menu = json_encode($items, JSON_THROW_ON_ERROR);

        $this->assertStringContainsString('notice='.rawurlencode(__('terminals.copies.wished_notice')), $menu);

        $this->asActor($userId, fn (): mixed => $this->dispatch($this->cleanUpOf($child)));
        $this->sendState($child->copy_branch->get(), ['notes.txt']);

        $notification = Notification::query()->latest('id')->firstOrFail();

        $this->assertSame(__('terminals.copies.kept_title'), $notification->title);
        $this->assertStringContainsString('notes.txt', $notification->text);
    }

    public function test_the_answer_says_when_the_machine_is_not_connected_and_the_wish_waits(): void
    {
        [$parent, $child] = $this->doneWriter();

        $this->dispatch(new DisconnectTerminalChatCommand($parent->id));

        $this->cleanUpBy($parent, $child)->assertHasNoErrors()->assertSee(__('terminals.copies.wished_away'));
        $this->travel(2)->days();

        $this->assertSame([$child->copy_branch->get()], $this->minuteRound()['copiesToRead']);
    }

    public function test_a_round_of_every_minute_asks_nothing_about_copies_while_nobody_waits(): void
    {
        [, $child] = $this->doneWriter();

        $answer = $this->minuteRound();

        $this->assertSame([], $answer['copiesToRead']);
        $this->assertSame([], $answer['copyRemovals']);
        $this->assertSame([], $this->app->make(MachineCopyLog::class)->wantedBranches());
    }

    /**
     * The chat of a child agent with a copy that reported and whose program ended, behind that of its parent.
     *
     * @return array{TerminalChat, TerminalChat}
     */
    private function doneWriter(): array
    {
        $this->parent ??= $this->startedParent();
        $assigned = $this->dispatchedBy($this->parent, ['read', 'write']);
        $inboxes = $this->domain(InboxesApi::class);
        $actorId = $this->domain(AgentsApi::class)->findById($assigned->agentId)->get()->actorId;
        $chat = TerminalChat::query()->forAgent($actorId)->sole();

        $this->asActor($actorId, static fn () => $inboxes->send($assigned->inboxId, 'The work is done.'));
        $this->dispatch(new EndDriverRunCommand($chat->driver_run_id));

        return [$this->parent, $chat->refresh()];
    }

    /**
     * The agent of the chat.
     */
    private function agentOf(TerminalChat $chat): Agent
    {
        return Agent::query()->forActorId($chat->agent_actor_id)->sole();
    }

    /**
     * The clean-up of the agent of the chat.
     */
    private function cleanUpOf(TerminalChat $chat): CleanUpAgentCommand
    {
        return new CleanUpAgentCommand($this->agentOf($chat)->id, CleanUpAgentData::new());
    }

    /**
     * What the parent reads when it calls the clean-up of the child.
     */
    private function cleanUpBy(TerminalChat $parent, TerminalChat $child): TestResponse
    {
        $arguments = ['agent' => $this->agentOf($child)->id];

        return $this->asActor(
            $parent->agent_actor_id,
            static fn (): TestResponse => JournalServer::tool(CleanUpAgentTool::class, $arguments),
        );
    }

    /**
     * What the journal answers to the round of every minute of a machine on which a command runs.
     *
     * @return array{copyRemovals: list<array<string, mixed>>, copiesToRead: list<string>}
     */
    private function minuteRound(): array
    {
        return $this->send(['running' => (string) Str::ulid()]);
    }

    /**
     * Deletes the agent of the chat.
     */
    private function deleteAgentOf(TerminalChat $chat): void
    {
        $this->dispatch(new DeleteAgentCommand($this->agentIdOf($chat), DeleteAgentData::new(isForced: true)));
    }

    /**
     * Checks what the Cleanup page notes above its list.
     */
    private function assertCleanupNotes(string|null $note): void
    {
        $this->flushHeaders();

        $this->get(route('projects.unused-files'))->assertInertia(static fn (AssertableInertia $page) => $page
            ->where('frame.note', $note));
    }

    /**
     * The chat of a child agent with a copy of the project, whose program ended.
     */
    private function stoppedWriter(): TerminalChat
    {
        $parent = $this->startedParent();

        $this->dispatchedBy($parent, ['read', 'write']);

        $chat = TerminalChat::query()->whereKeyNot($parent->id)->sole();

        $this->dispatch(new DisconnectTerminalChatCommand($chat->id));

        return $chat;
    }

    /**
     * What keeps the copy of the child agent when the files may be lost.
     *
     * @param  TerminalChat  $child
     * @param  list<string>  $lostFiles
     * @return list<LooseFileReason|UnmergedCommitReason|CopyUnread>
     */
    private function statusFor(TerminalChat $child, array $lostFiles = []): array
    {
        return $this->app->make(AgentCleaner::class)
            ->statusFor($child->agent_actor_id, $lostFiles)
            ->reasons;
    }

    /**
     * What the journal answers to the machine that has copies on the branches.
     *
     * @param  string  ...$branches
     * @return array{copyRemovals: list<array<string, mixed>>, copiesToRead: list<string>}
     */
    private function round(string ...$branches): array
    {
        return $this->send(['copies' => implode(',', $branches)]);
    }

    /**
     * Has the machine say what the copy on the branch holds.
     *
     * @param  string  $branch
     * @param  list<string>  $files
     * @param  list<string>  $commits
     * @param  array<string, int>  $fields
     * @return void
     */
    private function sendState(string $branch, array $files = [], array $commits = [], array $fields = []): void
    {
        $this->send([
            'copy' => $branch,
            'head' => self::HEAD,
            'files' => $files,
            'fileCount' => count($files),
            'commits' => $commits,
            'commitCount' => count($commits),
            ...$fields,
        ]);
    }

    /**
     * @param  array<string, mixed>  $fields
     * @return array{copyRemovals: list<array<string, mixed>>, copiesToRead: list<string>}
     */
    private function send(array $fields): array
    {
        return $this->withToken(self::TOKEN)->post(route('terminals.commands'), $fields)->assertOk()->json();
    }
}
