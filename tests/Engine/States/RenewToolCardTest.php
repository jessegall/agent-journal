<?php

declare(strict_types=1);

namespace Tests\Engine\States;

use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\States\Commands\RenewToolCard\RenewToolCardCommand;
use App\Engine\States\Models\ToolCard;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RenewToolCardCommand::class)]
final class RenewToolCardTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_a_stale_card_is_written_anew_for_the_run_the_agent_works_in(): void
    {
        $agent = $this->agentActor();
        $run = $this->workInRun($agent, 'chat');

        ToolCard::markStale();

        $this->dispatch(new RenewToolCardCommand($agent->actorId()));

        $card = ToolCard::query()->forActor($agent)->sole();

        $this->assertFalse($card->is_stale);
        $this->assertTrue($card->holdsFor($run->id));
    }

    public function test_an_agent_that_works_no_longer_keeps_no_card(): void
    {
        $agent = $this->agentActor();
        $run = $this->workInRun($agent, 'chat');

        $this->dispatch(new EndDriverRunCommand($run->id));
        $this->dispatch(new RenewToolCardCommand($agent->actorId()));

        $this->assertTrue(ToolCard::query()->forActor($agent)->doesntExist());
    }
}
