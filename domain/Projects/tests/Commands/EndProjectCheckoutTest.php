<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Commands;

use Domain\Projects\Commands\EndProjectCheckout\EndProjectCheckoutCommand;
use Domain\Projects\Events\ProjectCheckoutEnded;
use Domain\Projects\Tests\Support\SeedsAgentProjects;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(EndProjectCheckoutCommand::class)]
final class EndProjectCheckoutTest extends EngineTestCase
{
    use SeedsAgentProjects;

    public function test_an_agent_whose_project_is_removed_works_in_the_one_it_had_before(): void
    {
        $this->actor();

        $agent = $this->agentWithProjects(
            $this->readyProject('/projects/atlas'),
            $this->readyProject('/projects/hermes'),
        );

        [$newest, $oldest] = $this->checkoutsOf($agent);

        $this->recordEvents();

        $this->dispatch(new EndProjectCheckoutCommand($newest->project_id, $newest->id));

        $this->assertRaised(ProjectCheckoutEnded::class);
        $this->assertSame([$oldest->id], array_column($this->checkoutsOf($agent), 'id'));
    }
}
