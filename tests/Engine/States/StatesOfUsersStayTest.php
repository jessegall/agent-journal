<?php

declare(strict_types=1);

namespace Tests\Engine\States;

use App\Engine\States\Commands\PushRootStates\PushRootStatesCommand;
use App\Engine\States\Models\ActorFrame;
use Domain\Core\Agents\Jobs\FinishedAgentStateCleanup;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(FinishedAgentStateCleanup::class)]
final class StatesOfUsersStayTest extends EngineTestCase
{
    use SeedsAssignments;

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
