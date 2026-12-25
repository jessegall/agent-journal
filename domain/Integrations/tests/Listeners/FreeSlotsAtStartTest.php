<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Listeners;

use Domain\Integrations\Dto\ContainerCaller;
use Domain\Integrations\Listeners\FreeSlotsAtStart;
use Domain\Integrations\Support\TransferSlotKeeper;
use Illuminate\Console\Events\CommandStarting;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\NullOutput;
use Tests\Support\Attributes\ListenerTest;
use Tests\Support\EngineTestCase;

#[ListenerTest(FreeSlotsAtStart::class)]
final class FreeSlotsAtStartTest extends EngineTestCase
{
    public function test_the_start_of_the_web_server_frees_every_slot_and_another_command_none(): void
    {
        $keeper = $this->app->make(TransferSlotKeeper::class);
        $caller = new ContainerCaller('one');

        foreach (range(1, 12) as $number) {
            $keeper->slotFor($caller);
        }

        event(new CommandStarting('schedule:run', new ArrayInput([]), new NullOutput()));
        $this->assertTrue($keeper->slotFor($caller)->isEmpty());

        event(new CommandStarting('octane:frankenphp', new ArrayInput([]), new NullOutput()));
        $this->assertTrue($keeper->slotFor($caller)->isDefined());
    }
}
