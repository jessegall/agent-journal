<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Http;

use App\Drivers\Claude\TerminalDriver;
use App\Engine\Options\None;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Core\Agents\Http\Extensions\StopAgentSpotlight;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(StopAgentSpotlight::class)]
final class StopAgentSpotlightTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsInbox;

    public function test_it_offers_each_agent_at_work_and_asks_before_it_stops_one(): void
    {
        $this->actor();

        $name = $this->agentAtWork();

        [$line] = $this->app->make(StopAgentSpotlight::class)->items();
        [$stop] = $line->item->items;
        $page = $stop->action->get()->page;

        $this->assertSame(__('agents.spotlight.stop'), $line->item->label);
        $this->assertSame($name, $stop->label);
        $this->assertSame(__('agents.spotlight.stop_question', ['name' => $name]), $page->confirm->get());
    }

    public function test_an_agent_somebody_may_not_stop_is_not_offered(): void
    {
        $this->actor();
        $this->agentAtWork();
        $this->actor();

        $this->assertSame([], $this->app->make(StopAgentSpotlight::class)->items());
    }

    public function test_nothing_is_offered_while_no_agent_works(): void
    {
        $this->actor();
        $this->agentActor();

        $this->assertSame([], $this->app->make(StopAgentSpotlight::class)->items());
    }

    /**
     * The name of a new agent of the signed-in user that works on a turn.
     */
    private function agentAtWork(): string
    {
        $agent = Agent::query()->where('actor_id', $this->agentActor()->actorId())->sole();
        $inbox = $this->openInbox('Routes', [$agent->asResource()]);

        $this->dispatch(new CreateDriverRunCommand(
            $agent->actor_id,
            $inbox->id,
            DriverRun::hashOf('token'),
            driver: TerminalDriver::class,
            workingFolder: None::create(),
        ));

        return $agent->name;
    }
}
