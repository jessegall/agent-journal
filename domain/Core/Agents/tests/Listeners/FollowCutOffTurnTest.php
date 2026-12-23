<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Listeners;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Sessions\Commands\CutOffDriverRun\CutOffDriverRunCommand;
use Domain\Core\Agents\Exceptions\AgentRefused;
use Domain\Core\Agents\Listeners\FollowCutOffTurn;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Tests\Support\ResolvesMessages;
use Tests\Support\Attributes\ListenerTest;
use Tests\Support\EngineTestCase;

#[ListenerTest(FollowCutOffTurn::class)]
final class FollowCutOffTurnTest extends EngineTestCase
{
    use ResolvesMessages;
    use SeedsAccounts;

    public function test_only_the_third_cut_off_in_a_row_says_that_the_agent_waits(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();
        $inboxId = $this->domain(InboxesApi::class)->create(label: 'Talk', members: [$user, $agent])->id;

        $this->cutOffTurn($agent, $inboxId);
        $this->cutOffTurn($agent, $inboxId);

        $this->assertSame([], $this->messagesIn($inboxId));

        $this->cutOffTurn($agent, $inboxId);

        $this->assertSame(
            [AgentRefused::cutOffTooOften()->getMessage()],
            $this->bodiesWrittenBy($inboxId, $agent->actorId()),
        );
    }

    /**
     * Starts a turn of the agent in the inbox and cuts it off.
     */
    private function cutOffTurn(Actor $agent, string $inboxId): void
    {
        $this->travel(1)->seconds();

        $run = $this->workInRun($agent, $inboxId);

        $this->dispatch(new CutOffDriverRunCommand($run->actor_id, $run->id));
    }
}
