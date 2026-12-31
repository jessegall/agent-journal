<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\States;

use App\Drivers\Claude\StreamJsonDriver;
use App\Drivers\Codex\AppServerDriver;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Options\None;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Commands\StopDriverRun\StopDriverRunCommand;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Enums\StoppedWork;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\States\Enums\HookType;
use Domain\Core\Agents\States\StoppedWorkState;
use Domain\Core\Agents\Tests\Support\OwesReplies;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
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
     * @param  class-string<Driver>  $driver
     */
    #[DataProvider('programs')]
    public function test_only_a_stop_that_ends_the_work_is_told(string $driver): void
    {
        $this->stopTurn(StoppedWork::Paused, $driver);
        $this->startTurnOn($driver);

        $this->assertStringNotContainsString(__('agents.prompts.work_stopped'), $this->toldAtPrompt());

        $this->endTurn();
        $this->stopTurn(StoppedWork::Ended, $driver);
        $this->startTurnOn($driver);

        $this->assertStringContainsString(__('agents.prompts.work_stopped'), $this->toldAtPrompt());
    }

    /**
     * @return array<string, array{class-string<Driver>}>
     */
    public static function programs(): array
    {
        return ['Claude' => [StreamJsonDriver::class], 'Codex' => [AppServerDriver::class]];
    }

    /**
     * Starts a turn of the agent that its user stops.
     *
     * @param  StoppedWork  $work
     * @param  class-string<Driver>  $driver
     */
    private function stopTurn(StoppedWork $work = StoppedWork::Ended, string $driver = StreamJsonDriver::class): void
    {
        $this->app->instance(DockerService::class, new SeenDocker());

        $this->startTurnOn($driver);
        $this->dispatch(new StopDriverRunCommand($this->openRunId(), $work));
        $this->endTurn();
    }

    /**
     * Starts a turn of the agent in the chat, run by the driver.
     *
     * @param  class-string<Driver>  $driver
     */
    private function startTurnOn(string $driver): void
    {
        $this->dispatch(new CreateDriverRunCommand(
            $this->agent->actorId(),
            $this->inboxId,
            DriverRun::hashOf(Str::random()),
            $driver,
            DriverRunType::Turn,
            workingFolder: None::create(),
        ));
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
