<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Listeners;

use App\Engine\States\Models\ActorFrame;
use Domain\Core\Agents\Jobs\FinishedAgentStateCleanup;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Listeners\RestoreStatesOfReader;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\ListenerTest;
use Tests\Support\EngineTestCase;

#[ListenerTest(RestoreStatesOfReader::class)]
final class RestoreStatesOfReaderTest extends EngineTestCase
{
    use SeedsAssignments;

    public function test_a_message_still_starts_an_agent_whose_states_were_cleared(): void
    {
        Queue::fake();

        [$parent, $child, $inboxId] = $this->assignedFamily();

        Agent::query()->whereKey($child->id)->update(['is_dismissed' => true]);
        $this->travel(61)->minutes();
        $this->app->call([new FinishedAgentStateCleanup(), 'handle']);
        $this->assertFalse(ActorFrame::query()->forActor($child->actorId)->exists());

        $messageId = $this->asActor($parent, fn (): string => $this->write($inboxId, 'One thing more.'));

        $this->assertTrue(ActorFrame::query()->forActor($child->actorId)->forTypes(['agents.root'])->exists());
        $this->assertFalse(Agent::query()->findOrFail($child->id)->is_dismissed);

        Queue::assertPushed(
            static fn (ReplyToMessage $reply): bool => $reply->actorId === $child->actorId && $reply->messageId === $messageId,
        );
    }
}
