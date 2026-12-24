<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Commands;

use App\Engine\Drivers\Data\CopyLagData;
use App\Engine\States\Models\ActorFrame;
use App\Engine\States\StateTypeRegistry;
use Domain\Core\Agents\Commands\RecordCopyLag\RecordCopyLagCommand;
use Domain\Core\Agents\Events\AgentCopyLagChanged;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\States\HeldNoticesState;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(RecordCopyLagCommand::class)]
final class RecordCopyLagTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsAssignments;

    public function test_the_lag_is_kept_and_raised(): void
    {
        $agent = Agent::query()->forActorId($this->agentActor()->actorId())->sole();

        $this->recordEvents();
        $this->fallBehind($agent, 'b2', 2, ['lamp.php']);

        $lag = $agent->refresh()->copy_lag->getOrThrow();

        $this->assertSame(['main', 'b2', 2, ['lamp.php']], [$lag->base, $lag->commit, $lag->commits, $lag->files]);
        $this->assertRaised(
            AgentCopyLagChanged::class,
            static fn (AgentCopyLagChanged $event): bool => $event->lag->commit === 'b2',
        );
    }

    public function test_the_parent_gets_one_notice_for_each_file_both_sides_changed(): void
    {
        Queue::fake([ReplyToMessage::class]);

        [$parent, $child] = $this->assignedFamily();
        $agent = Agent::query()->forActorId($child->actorId())->sole();

        $this->fallBehind($agent, 'a1', 1, []);
        $this->assertSame([], $this->noticesOf($parent->actorId()));

        $this->fallBehind($agent, 'b2', 2, ['lamp.php']);
        $this->fallBehind($agent, 'c3', 3, ['lamp.php']);

        $notices = $this->noticesOf($parent->actorId());

        $this->assertCount(1, $notices);
        $this->assertStringContainsString("The copy of {$agent->name} misses 2 commits of main", $notices[0]);
        $this->assertStringContainsString('lamp.php', $notices[0]);
    }

    /**
     * Records that the copy of the agent misses the commits, with the files both sides changed.
     *
     * @param  Agent  $agent
     * @param  string  $commit
     * @param  int  $commits
     * @param  list<string>  $files
     */
    private function fallBehind(Agent $agent, string $commit, int $commits, array $files): void
    {
        $this->dispatch(new RecordCopyLagCommand($agent->id, new CopyLagData('main', $commit, $commits, $files)));
    }

    /**
     * The notices the actor holds.
     *
     * @param  string  $actorId
     * @return list<string>
     */
    private function noticesOf(string $actorId): array
    {
        $frames = ActorFrame::query()
            ->where('actor_id', $actorId)
            ->where('type', StateTypeRegistry::nameOfClass(HeldNoticesState::class));

        return collect($frames->get())
            ->flatMap(static fn (ActorFrame $frame): array => $frame->data['heldNotices'] ?? [])
            ->pluck('text')
            ->values()
            ->all();
    }
}
