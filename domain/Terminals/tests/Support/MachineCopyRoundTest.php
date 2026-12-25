<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Support;

use App\Engine\Drivers\CleanUp\AgentCleaner;
use App\Engine\Drivers\CleanUp\Exceptions\CleanUpRefused;
use App\Engine\Drivers\CleanUp\Reasons\CopyUnread;
use App\Engine\Drivers\CleanUp\Reasons\LooseFileReason;
use App\Engine\Drivers\CleanUp\Reasons\UnmergedCommitReason;
use Domain\Core\Agents\Models\Agent;
use Domain\Terminals\Commands\DisconnectTerminalChat\DisconnectTerminalChatCommand;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Support\MachineCopyRound;
use Domain\Terminals\Tests\Concerns\DispatchesLocalSubagents;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(MachineCopyRound::class)]
final class MachineCopyRoundTest extends EngineTestCase
{
    use DispatchesLocalSubagents;

    private const string TOKEN = 'a-terminal-token';

    private const string HEAD = '0123456789abcdef0123456789abcdef01234567';

    public function test_a_machine_looks_at_the_copy_of_a_subagent_that_stopped_once_in_a_while(): void
    {
        $subagent = $this->stoppedWriter();
        $branch = $subagent->copy_branch->get();

        $this->assertSame([], $this->round($branch)['copiesToRead']);

        $this->travel(6)->minutes();
        $this->assertSame([$branch], $this->round($branch, 'journal/unknown-abc123')['copiesToRead']);

        $this->sendState($branch);
        $this->assertSame([], $this->round($branch)['copiesToRead']);

        $this->travel(11)->minutes();
        $this->assertSame([$branch], $this->round($branch)['copiesToRead']);
    }

    public function test_a_copy_names_every_reason_that_keeps_it(): void
    {
        $subagent = $this->stoppedWriter();
        $branch = $subagent->copy_branch->get();

        $this->assertEquals([new CopyUnread()], $this->statusFor($subagent));

        $this->sendState($branch, ['notes.txt', 'work.txt'], ['abc123 Second step', 'def456 First step']);
        $reasons = $this->statusFor($subagent);

        $this->assertInstanceOf(LooseFileReason::class, $reasons[0]);
        $this->assertInstanceOf(UnmergedCommitReason::class, $reasons[1]);
        $this->assertStringContainsString('notes.txt, work.txt', $reasons[0]->text());
        $this->assertStringContainsString('Second step', $reasons[1]->text());

        [$loose, $unmerged] = $this->statusFor($subagent, ['notes.txt']);
        $this->assertStringNotContainsString('notes.txt', $loose->text());
        $this->assertInstanceOf(UnmergedCommitReason::class, $unmerged);

        $this->assertCount(1, $this->statusFor($subagent, ['notes.txt', 'work.txt']));

        $this->travel(21)->minutes();
        $this->assertEquals([new CopyUnread()], $this->statusFor($subagent));
    }

    public function test_the_machine_removes_a_copy_that_was_cleaned_up_until_it_says_so(): void
    {
        $subagent = $this->stoppedWriter();
        $branch = $subagent->copy_branch->get();

        $this->travel(6)->minutes();
        $this->sendState($branch, ['lingering.txt']);

        $cleaner = $this->app->make(AgentCleaner::class);

        $cleaner->cleanUp($subagent->agent_actor_id, ['lingering.txt']);

        $removal = ['branch' => $branch, 'head' => self::HEAD, 'files' => ['lingering.txt'], 'isForced' => false];

        $this->assertSame([$removal], $this->round($branch)['copyRemovals']);
        $this->assertSame([$removal], $this->round($branch)['copyRemovals']);

        $this->send(['removedCopy' => $branch, 'changes' => '/home/ada/kept.patch']);
        $this->assertSame([], $this->round()['copyRemovals']);
    }

    public function test_a_copy_that_is_gone_keeps_nobody_waiting_until_the_machine_has_a_new_one(): void
    {
        $subagent = $this->stoppedWriter();
        $branch = $subagent->copy_branch->get();

        $this->send(['removedCopy' => $branch]);
        $this->travel(1)->day();
        $this->assertSame([], $this->statusFor($subagent));

        $this->round($branch);
        $this->assertEquals([new CopyUnread()], $this->statusFor($subagent));
    }

    public function test_the_room_a_copy_takes_is_told_until_the_copy_is_gone(): void
    {
        $subagent = $this->stoppedWriter();
        $branch = $subagent->copy_branch->get();
        $agent = Agent::query()->forActorId($subagent->agent_actor_id)->sole();

        $this->sendState($branch, fields: ['bytes' => 4096]);
        $this->assertSame(4096, $agent->refresh()->copy_bytes->get());

        $this->sendState($branch);
        $this->assertSame(4096, $agent->refresh()->copy_bytes->get());

        $this->send(['removedCopy' => $branch]);
        $this->assertTrue($agent->refresh()->copy_bytes->isEmpty());
    }

    public function test_a_copy_that_holds_something_new_is_not_removed_and_only_force_takes_it(): void
    {
        $subagent = $this->stoppedWriter();
        $branch = $subagent->copy_branch->get();
        $cleaner = $this->app->make(AgentCleaner::class);

        $this->sendState($branch);
        $cleaner->cleanUp($subagent->agent_actor_id);

        $this->sendState($branch, commits: ['abc123 Late work'], fields: ['kept' => 1]);
        $this->assertSame([], $this->round($branch)['copyRemovals']);

        $cleaner->forceCleanUp($subagent->agent_actor_id);
        $this->assertTrue($this->round($branch)['copyRemovals'][0]['isForced']);

        $this->sendState($branch, commits: ['abc123 Late work']);
        $this->assertCount(1, $this->round($branch)['copyRemovals']);

        $this->expectException(CleanUpRefused::class);
        $cleaner->cleanUp($subagent->agent_actor_id);
    }

    public function test_the_copy_of_a_dismissed_subagent_goes_by_itself_unless_something_keeps_it(): void
    {
        $subagent = $this->stoppedWriter();
        $branch = $subagent->copy_branch->get();

        $this->travel(6)->minutes();
        $this->sendState($branch, ['work.txt']);

        Agent::query()->forActorId($subagent->agent_actor_id)->update(['is_dismissed' => true]);
        $this->assertSame([], $this->round($branch)['copyRemovals']);

        $this->sendState($branch);
        $this->assertSame($branch, $this->round($branch)['copyRemovals'][0]['branch']);
    }

    public function test_a_subagent_that_works_again_keeps_its_copy_and_force_waits_until_it_stopped(): void
    {
        $subagent = $this->stoppedWriter();
        $branch = $subagent->copy_branch->get();
        $chat = TerminalChat::query()->whereKey($subagent->id);
        $cleaner = $this->app->make(AgentCleaner::class);

        $this->sendState($branch);
        $cleaner->cleanUp($subagent->agent_actor_id);

        $chat->clone()->update(['is_connected' => true]);
        $this->assertSame([], $this->round($branch)['copyRemovals']);

        $chat->clone()->update(['is_connected' => false]);
        $this->assertSame([], $this->round($branch)['copyRemovals']);

        $cleaner->forceCleanUp($subagent->agent_actor_id);

        $chat->clone()->update(['is_connected' => true]);
        $this->assertSame([], $this->round($branch)['copyRemovals']);

        $chat->clone()->update(['is_connected' => false]);
        $this->assertCount(1, $this->round($branch)['copyRemovals']);
    }

    public function test_the_terminal_of_another_user_neither_reads_nor_changes_a_copy(): void
    {
        $subagent = $this->stoppedWriter();
        $branch = $subagent->copy_branch->get();

        $this->travel(6)->minutes();
        TerminalChat::query()->whereKey($subagent->id)->update(['owner_id' => $this->newActor()->actorId()]);

        $this->sendState($branch);

        $this->assertSame([], $this->round($branch)['copiesToRead']);
        $this->assertEquals([new CopyUnread()], $this->statusFor($subagent));
    }

    /**
     * The chat of a subagent with a copy of the project, whose program ended.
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
     * What keeps the copy of the subagent when the files may be lost.
     *
     * @param  TerminalChat  $subagent
     * @param  list<string>  $lostFiles
     * @return list<LooseFileReason|UnmergedCommitReason|CopyUnread>
     */
    private function statusFor(TerminalChat $subagent, array $lostFiles = []): array
    {
        return $this->app->make(AgentCleaner::class)
            ->statusFor($subagent->agent_actor_id, $lostFiles)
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
