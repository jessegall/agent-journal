<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Listeners;

use App\Drivers\Codex\AppServerDriver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Chat\Broadcasts\AgentMessageStateShown;
use Domain\Chat\Listeners\ShowAgentMessageState;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Facades\Event;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ShowAgentMessageState::class)]
final class ShowAgentMessageStateTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsInbox;

    public function test_a_chat_with_a_box_of_the_agents_gets_what_they_do_and_asks_nothing(): void
    {
        $user = $this->actor();
        [$agent, $other] = [$this->agentActor(), $this->agentActor()];
        $chatId = $this->openInbox('Talk', [$user, $agent])->id;
        $agentsId = $this->openInbox('Between agents', [$agent, $other])->id;

        $this->asActor($agent, fn () => $this->domain(InboxesApi::class)->send($agentsId, 'Look at the socket.'));
        $this->actingAs($user);

        $page = $this->get(route('chats.show', $chatId))->viewData('page');

        Event::fake([AgentMessageStateShown::class]);

        $runId = $this->startRunOf($other, $agentsId);

        $working = Event::dispatched(AgentMessageStateShown::class)->last()[0];

        $this->assertContains($user->actorId(), $working->viewerIds);
        $this->assertSame($agentsId, $working->inboxId);
        $this->assertTrue($working->state->get()->isWorking);

        $this->dispatch(new EndDriverRunCommand($runId));

        $this->assertTrue(Event::dispatched(AgentMessageStateShown::class)->last()[0]->state->isEmpty());

        $events = $page['liveProps']['agentMessageStates']['listeners'][0]['events'];

        $this->assertSame([".MessageBoxEvent@inbox:{$chatId}"], $events);
    }

    public function test_a_run_no_chat_has_a_box_of_sends_nothing(): void
    {
        $agent = $this->agentActor();
        $inboxId = $this->openInbox('Alone', [$agent])->id;

        Event::fake([AgentMessageStateShown::class]);

        $this->startRunOf($agent, $inboxId);

        Event::assertNotDispatched(AgentMessageStateShown::class);
    }

    private function startRunOf(Actor $agent, string $inboxId): string
    {
        $token = DriverRun::hashOf($inboxId);

        return $this->dispatch(
            new CreateDriverRunCommand($agent->actorId(), $inboxId, $token, AppServerDriver::class),
        )->id;
    }
}
