<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\States;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Commands\StopDriverRun\StopDriverRunCommand;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\States\Enums\HookType;
use Domain\Core\Agents\States\StoppedWorkState;
use Domain\Core\Agents\Tests\Support\OwesReplies;
use Tests\Drivers\SeenDocker;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(StoppedWorkState::class)]
final class StoppedWorkStateTest extends EngineTestCase
{
    use OwesReplies;

    public function test_the_next_turn_about_the_same_chat_hears_of_the_stop_once(): void
    {
        $this->stopTurn();
        $this->startTurn();

        $this->assertStringContainsString(__('agents.prompts.work_stopped'), $this->toldAtPrompt());
        $this->assertStringNotContainsString(__('agents.prompts.work_stopped'), $this->toldAtPrompt());
    }

    public function test_a_turn_about_another_chat_hears_nothing_of_it_and_the_next_one_there_still_does(): void
    {
        $this->stopTurn();
        $this->startTurnElsewhere();

        $this->assertStringNotContainsString(__('agents.prompts.work_stopped'), $this->toldAtPrompt());

        $this->endTurn();
        $this->startTurn();

        $this->assertStringContainsString(__('agents.prompts.work_stopped'), $this->toldAtPrompt());
    }

    /**
     * Starts a turn of the agent that its user stops.
     */
    private function stopTurn(): void
    {
        $this->app->instance(DockerService::class, new SeenDocker());

        $this->startTurn();
        $this->dispatch(new StopDriverRunCommand($this->openRunId()));
        $this->endTurn();
    }

    /**
     * Ends the run the agent has open.
     */
    private function endTurn(): void
    {
        $this->dispatch(new EndDriverRunCommand($this->openRunId()));
    }

    /**
     * What the agent reads with a prompt.
     */
    private function toldAtPrompt(): string
    {
        return $this->listen(HookType::PromptSubmitted, ToolType::Other)->context->getOrElse('');
    }

    /**
     * The id of the run the agent has open.
     */
    private function openRunId(): string
    {
        return DriverRun::query()->forActors([$this->agent->actorId()])->notEnded()->sole()->id;
    }
}
