<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Jobs;

use App\Engine\States\Commands\PushRootStates\PushRootStatesCommand;
use App\Engine\States\Models\ActorFrame;
use Domain\Core\Agents\Jobs\FinishedAgentStateCleanup;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(FinishedAgentStateCleanup::class)]
final class FinishedAgentStateCleanupTest extends EngineTestCase
{
    use SeedsAssignments;

    public function test_the_states_of_a_cleaned_up_agent_go_an_hour_after_their_last_change(): void
    {
        Queue::fake();

        [$parent, $child] = $this->assignedFamily();

        $this->cleanUp();
        $this->assertTrue($this->holdsStates($child->actorId));

        Agent::query()->whereKey($child->id)->update(['is_dismissed' => true]);
        $this->cleanUp();
        $this->assertTrue($this->holdsStates($child->actorId));

        $this->travel(61)->minutes();
        $this->cleanUp();
        $this->assertFalse($this->holdsStates($child->actorId));
        $this->assertTrue($this->holdsStates($parent->actorId));
    }

    public function test_a_message_still_starts_an_agent_whose_states_were_cleared(): void
    {
        Queue::fake();

        [$parent, $child, $inboxId] = $this->assignedFamily();

        Agent::query()->whereKey($child->id)->update(['is_dismissed' => true]);
        $this->travel(61)->minutes();
        $this->cleanUp();
        $this->assertFalse($this->holdsStates($child->actorId));

        $messageId = $this->asActor($parent, fn (): string => $this->write($inboxId, 'One thing more.'));

        $this->assertTrue($this->holdsStates($child->actorId));
        $this->assertFalse(Agent::query()->findOrFail($child->id)->is_dismissed);

        Queue::assertPushed(
            static fn (ReplyToMessage $reply): bool => $reply->actorId === $child->actorId && $reply->messageId === $messageId,
        );
    }

    public function test_the_states_of_a_user_stay(): void
    {
        $user = $this->actor();

        $this->dispatch(new PushRootStatesCommand($user->actorId()));
        $this->assertTrue($this->holdsStates($user->actorId()));

        $this->travel(9)->days();
        $this->cleanUp();

        $this->assertTrue($this->holdsStates($user->actorId()));
    }

    private function cleanUp(): void
    {
        $this->app->call([new FinishedAgentStateCleanup(), 'handle']);
    }

    private function holdsStates(string $actorId): bool
    {
        return ActorFrame::query()->forActor($actorId)->withoutCleared()->exists();
    }
}
