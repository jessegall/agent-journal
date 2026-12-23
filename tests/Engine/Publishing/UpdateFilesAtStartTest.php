<?php

declare(strict_types=1);

namespace Tests\Engine\Publishing;

use App\Engine\Publishing\AutomaticPublishing;
use App\Engine\Publishing\Jobs\UpdateStartedAgent;
use App\Engine\Publishing\Listeners\UpdateFilesAtStart;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Events\DriverRunStarted;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\ListenerTest;
use Tests\Support\EngineTestCase;

#[ListenerTest(UpdateFilesAtStart::class)]
final class UpdateFilesAtStartTest extends EngineTestCase
{
    public function test_only_an_agent_that_starts_in_a_terminal_gets_an_update_of_its_files(): void
    {
        $this->publishByItself(true);

        Queue::fake();

        $this->start('in-a-terminal', DriverRunType::Terminal);
        $this->start('in-a-turn', DriverRunType::Turn);

        $updated = Queue::pushed(UpdateStartedAgent::class)
            ->map(static fn (UpdateStartedAgent $job): string => $job->actorId)
            ->all();

        $this->assertSame(['in-a-terminal'], $updated);
    }

    public function test_nothing_is_updated_while_a_user_publishes_by_hand(): void
    {
        $this->publishByItself(false);

        Queue::fake();

        $this->start('in-a-terminal', DriverRunType::Terminal);

        Queue::assertNotPushed(UpdateStartedAgent::class);
    }

    /**
     * Turns the switch for changes that publish by themselves on or off.
     */
    private function publishByItself(bool $isOn): void
    {
        $this->actor();

        $this->dispatch(new UpdateSettingCommand(AutomaticPublishing::SETTING, $isOn));
    }

    /**
     * A run of the agent started.
     */
    private function start(string $actorId, DriverRunType $type): void
    {
        $started = new DriverRunStarted("run-of-{$actorId}", $actorId, 'inbox:chat', $type);

        $this->app->make(UpdateFilesAtStart::class)->handle($started);
    }
}
