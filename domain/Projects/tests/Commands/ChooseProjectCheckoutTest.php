<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Commands\ChooseProjectCheckout\ChooseProjectCheckoutCommand;
use Domain\Projects\Commands\EndProjectCheckout\EndProjectCheckoutCommand;
use Domain\Projects\Events\ProjectCheckoutChosen;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Tests\Support\SeedsAgentProjects;

#[CommandTest(ChooseProjectCheckoutCommand::class)]
final class ChooseProjectCheckoutTest extends EngineTestCase
{
    use SeedsAgentProjects;

    public function test_an_agent_works_in_the_chosen_project_and_keeps_the_other(): void
    {
        $this->actor();

        $agent = $this->agentWithProjects(
            $this->readyProject('/projects/atlas'),
            $this->readyProject('/projects/hermes'),
        );

        [$newest, $oldest] = $this->checkoutsOf($agent);

        $this->travel(1)->minutes();
        $this->recordEvents();

        $this->dispatch(new ChooseProjectCheckoutCommand($oldest->project_id, $oldest->id));

        $this->assertRaised(ProjectCheckoutChosen::class);
        $this->assertSame([$oldest->id, $newest->id], array_column($this->checkoutsOf($agent), 'id'));
    }

    public function test_a_project_that_was_removed_cannot_be_chosen(): void
    {
        $this->actor();

        $agent = $this->agentWithProjects($this->readyProject());
        [$checkout] = $this->checkoutsOf($agent);

        $this->dispatch(new EndProjectCheckoutCommand($checkout->project_id, $checkout->id));

        $this->expectExceptionObject(ProjectRefused::noCheckout());

        $this->dispatch(new ChooseProjectCheckoutCommand($checkout->project_id, $checkout->id));
    }
}
