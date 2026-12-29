<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Support;

use App\Engine\Options\Some;
use Domain\Core\Agents\Commands\DeleteAgent\DeleteAgentCommand;
use Domain\Core\Agents\Data\DeleteAgentData;
use Domain\Terminals\Commands\DisconnectTerminalChat\DisconnectTerminalChatCommand;
use Domain\Terminals\Commands\RecordTypedSettings\RecordTypedSettingsCommand;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Support\EndedAgentReader;
use Domain\Terminals\Tests\Concerns\DispatchesLocalAgents;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(EndedAgentReader::class)]
final class EndedAgentReaderTest extends EngineTestCase
{
    use DispatchesLocalAgents;

    public function test_a_child_is_over_minutes_after_its_program_ended_and_an_agent_of_a_user_never_is(): void
    {
        $parent = $this->startedParent();

        $this->dispatchedBy($parent);

        $chat = TerminalChat::query()->whereKeyNot($parent->id)->sole();
        $runIds = [$chat->driver_run_id, $parent->driver_run_id, (string) Str::ulid()];
        $reader = $this->app->make(EndedAgentReader::class);

        $this->travel(1)->hours();
        $this->assertSame([], $reader->endedAmong($runIds));

        $this->dispatch(new DisconnectTerminalChatCommand($chat->id));
        $this->dispatch(new DisconnectTerminalChatCommand($parent->id));

        $this->assertSame([], $reader->endedAmong($runIds));

        $this->travel(6)->minutes();
        $this->assertSame([$chat->driver_run_id], $reader->endedAmong($runIds));
    }

    public function test_a_later_change_of_the_chat_does_not_count_as_its_end(): void
    {
        $parent = $this->startedParent();

        $this->dispatchedBy($parent);

        $chat = TerminalChat::query()->whereKeyNot($parent->id)->sole();

        $this->dispatch(new DisconnectTerminalChatCommand($chat->id));
        $this->travel(6)->minutes();

        $this->dispatch(new RecordTypedSettingsCommand($chat->id, new Some('opus')));

        $ended = $this->app->make(EndedAgentReader::class)->endedAmong([$chat->driver_run_id]);

        $this->assertSame([$chat->driver_run_id], $ended);
    }

    public function test_a_copy_is_needed_until_its_child_is_dismissed_or_deleted(): void
    {
        $parent = $this->startedParent();
        $dismissed = $this->writerOf($parent, 'Ada');
        $deleted = $this->writerOf($parent, 'Bob');
        $waiting = $this->writerOf($parent, 'Eve');

        $branches = array_map(
            static fn (TerminalChat $chat): string => $chat->copy_branch->get(),
            [$dismissed, $deleted, $waiting],
        );

        $reader = $this->app->make(EndedAgentReader::class);

        $this->travel(1)->days();
        $this->assertSame([], $reader->unusedCopiesAmong([...$branches, 'journal/unknown-abc123']));

        $this->dismissAgentOf($dismissed);

        $this->dispatch(new DeleteAgentCommand($this->agentIdOf($deleted), DeleteAgentData::new()));

        $this->assertEqualsCanonicalizing(
            [$branches[0], $branches[1]],
            $reader->unusedCopiesAmong([...$branches, 'journal/unknown-abc123']),
        );
    }

    #[WritesRecords('a chat with each window, parent and report, as the ways of starting one leave them')]
    public function test_the_report_of_a_run_decides_about_its_cleanup_and_nothing_else_does(): void
    {
        $parent = $this->startedParent();
        $dismissed = $this->writerOf($parent, 'Ada');
        $waiting = $this->writerOf($parent, 'Eve');

        $this->dismissAgentOf($dismissed);

        $this->travel(6)->minutes();

        $reader = $this->app->make(EndedAgentReader::class);
        $branches = [$dismissed->copy_branch->get(), $waiting->copy_branch->get()];
        $runIds = [$dismissed->driver_run_id, $waiting->driver_run_id];

        $cases = [[true, true, true], [true, false, false], [false, true, false], [false, false, true]];

        foreach ($cases as [$ends, $window, $parented]) {
            TerminalChat::query()->whereKey([$dismissed->id, $waiting->id])->update([
                'ends_with_report' => $ends,
                'has_terminal_window' => $window,
                'parent_actor_id' => $parented ? $parent->agent_actor_id : null,
            ]);

            $this->assertSame($ends ? $runIds : [], $reader->endedAmong($runIds));
            $this->assertSame($ends ? [$branches[0]] : [], $reader->unusedCopiesAmong($branches));
        }
    }

    #[WritesRecords('a reporting chat that is gone while its child agent still has its terminal')]
    public function test_a_run_whose_child_still_works_is_not_over(): void
    {
        $parent = $this->startedParent();

        $this->dispatchedBy($parent);

        $child = TerminalChat::query()->whereKeyNot($parent->id)->sole();

        TerminalChat::query()->whereKey($parent->id)->update(['ends_with_report' => true]);

        $this->dispatch(new DisconnectTerminalChatCommand($parent->id));

        TerminalChat::query()->whereKey($child->id)->update(['is_connected' => true]);

        $this->travel(6)->minutes();

        $reader = $this->app->make(EndedAgentReader::class);

        $this->assertSame([], $reader->endedAmong([$parent->driver_run_id]));

        $this->dispatch(new DisconnectTerminalChatCommand($child->id));

        $this->assertSame([$parent->driver_run_id], $reader->endedAmong([$parent->driver_run_id]));
    }

    /**
     * The chat of a child agent with a copy of the project, whose program ended.
     */
    private function writerOf(TerminalChat $parent, string $role): TerminalChat
    {
        $this->dispatchedBy($parent, ['read', 'write'], role: $role);

        $chat = TerminalChat::query()->latest('id')->firstOrFail();

        $this->dispatch(new DisconnectTerminalChatCommand($chat->id));

        return $chat;
    }
}
