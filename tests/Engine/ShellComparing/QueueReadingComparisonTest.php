<?php

declare(strict_types=1);

namespace Tests\Engine\ShellComparing;

use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\ShellCall;
use App\Engine\Options\Some;
use App\Engine\Sessions\Events\HookCalled;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\Shell\Jobs\CompareReading;
use App\Engine\Shell\Listeners\QueueReadingComparison;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\ListenerTest;
use Tests\Support\EngineTestCase;

#[ListenerTest(QueueReadingComparison::class)]
final class QueueReadingComparisonTest extends EngineTestCase
{
    public function test_nothing_is_compared_until_the_setting_is_on(): void
    {
        Queue::fake();

        $this->callHook('PreToolUse');

        Queue::assertNothingPushed();
    }

    public function test_each_command_an_agent_requests_is_compared_once(): void
    {
        $this->actingOwner();
        $this->dispatch(new UpdateSettingCommand(QueueReadingComparison::SETTING, true));
        Queue::fake();

        $this->callHook('PreToolUse');
        $this->callHook('PostToolUse');

        Queue::assertPushedTimes(CompareReading::class, 1);
        Queue::assertPushed(static fn (CompareReading $job): bool => $job->command === 'cat a' && $job->hookId === 'hook-1');
    }

    /**
     * Gives the listener a hook call about the command.
     */
    private function callHook(string $event): void
    {
        $call = new HookCalled(
            'run-1',
            'actor-1',
            'work',
            $event,
            'hook-1',
            HookDecision::Neutral,
            wasStopped: false,
            changesContext: false,
            shell: new Some(new ShellCall('cat a')),
        );

        $this->app->make(QueueReadingComparison::class)->handle($call);
    }
}
