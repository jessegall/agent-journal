<?php

declare(strict_types=1);

namespace Tests\Drivers;

use App\Drivers\Jobs\BuildEveryAgentImage;
use App\Drivers\Listeners\BuildImagesAtStart;
use Illuminate\Console\Events\CommandStarting;
use Illuminate\Support\Facades\Queue;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\NullOutput;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(BuildImagesAtStart::class)]
final class BuildImagesAtStartTest extends EngineTestCase
{
    public function test_every_start_of_the_scheduler_has_the_images_looked_at_and_another_command_has_not(): void
    {
        Queue::fake();

        event(new CommandStarting('schedule:run', new ArrayInput([]), new NullOutput()));

        Queue::assertNotPushed(BuildEveryAgentImage::class);

        event(new CommandStarting('schedule:work', new ArrayInput([]), new NullOutput()));
        event(new CommandStarting('schedule:work', new ArrayInput([]), new NullOutput()));

        Queue::assertPushedTimes(BuildEveryAgentImage::class, 2);
    }
}
