<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Listeners;

use App\Engine\Drivers\Data\CopyLagData;
use Domain\Core\Agents\Commands\RecordCopyLag\RecordCopyLagCommand;
use Domain\Core\Agents\Events\AgentNoticeHeld;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Listeners\TellParentOfSharedChanges;
use Domain\Core\Agents\Models\Agent;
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

        $this->recordEvents();

        $this->dispatch(new RecordCopyLagCommand($agent->id, new CopyLagData('main', 'a1', 1, [])));
        $this->assertNotRaised(AgentNoticeHeld::class);

        $this->dispatch(new RecordCopyLagCommand($agent->id, new CopyLagData('main', 'b2', 2, ['lamp.php'])));
        $this->assertRaised(
            AgentNoticeHeld::class,
            static fn (AgentNoticeHeld $event): bool => $event->actorId === $parent->actorId()
                && $event->source === "copy-lag:{$agent->id}:b2"
                && str_contains($event->text, 'lamp.php'),
        );
    }
}
