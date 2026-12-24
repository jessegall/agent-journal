<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Listeners;

use App\Engine\Drivers\Data\CopyLagData;
use App\Engine\States\Models\ActorFrame;
use App\Engine\States\StateTypeRegistry;
use Domain\Core\Agents\Events\AgentCopyLagChanged;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Listeners\TellParentOfSharedChanges;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\States\HeldNoticesState;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\ListenerTest;
use Tests\Support\EngineTestCase;

#[ListenerTest(TellParentOfSharedChanges::class)]
final class TellParentOfSharedChangesTest extends EngineTestCase
{
    use SeedsAssignments;

    public function test_the_parent_hears_it_when_both_sides_changed_a_file(): void
    {
        Queue::fake([ReplyToMessage::class]);

        [$parent, $child] = $this->assignedFamily();
        $agent = Agent::query()->forActorId($child->actorId())->sole();

        $listener = $this->app->make(TellParentOfSharedChanges::class);
        $lag = new CopyLagData('main', 'b2', 2, ['lamp.php']);
        $notices = fn (): array => $this->noticesOf($parent->actorId());

        $listener->handle(new AgentCopyLagChanged($agent->id, $agent->actor_id, $agent->number, $lag, false));
        $this->assertSame([], $notices());

        $listener->handle(new AgentCopyLagChanged($agent->id, $agent->actor_id, $agent->number, $lag, true));
        $this->assertStringContainsString("The copy of {$agent->name} misses 2 commits of main", implode($notices()));
        $this->assertStringContainsString('lamp.php', implode($notices()));
    }

    /**
     * The notices the actor holds.
     *
     * @param  string  $actorId
     * @return list<string>
     */
    private function noticesOf(string $actorId): array
    {
        return ActorFrame::query()
            ->where('actor_id', $actorId)
            ->where('type', StateTypeRegistry::nameOfClass(HeldNoticesState::class))
            ->option()
            ->map(static fn (ActorFrame $frame): array => array_values(array_map(
                static fn (array $notice): string => $notice['text'],
                $frame->data['heldNotices'] ?? [],
            )))
            ->getOrElse([]);
    }
}
