<?php

declare(strict_types=1);

namespace Tests\Drivers;

use App\Drivers\Jobs\SweepAgentContainers;
use App\Drivers\Listeners\SweepAtStart;
use Illuminate\Console\Events\CommandStarting;
use Illuminate\Support\Facades\Queue;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\NullOutput;
use Tests\Support\Attributes\ListenerTest;
use Tests\Support\EngineTestCase;

#[ListenerTest(SweepAtStart::class)]
final class SweepAtStartTest extends EngineTestCase
{
    public function test_a_start_of_the_scheduler_has_the_containers_swept_and_another_command_has_not(): void
    {
        Queue::fake();

        event(new CommandStarting('schedule:run', new ArrayInput([]), new NullOutput()));
        Queue::assertNotPushed(SweepAgentContainers::class);

        event(new CommandStarting('schedule:work', new ArrayInput([]), new NullOutput()));
        Queue::assertPushedTimes(SweepAgentContainers::class, 1);
    }
}
