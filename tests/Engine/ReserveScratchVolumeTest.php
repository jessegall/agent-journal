<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Projects\Commands\ReserveScratchVolume\ReserveScratchVolumeCommand;
use App\Engine\Projects\Events\ScratchVolumeCreated;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(ReserveScratchVolumeCommand::class)]
final class ReserveScratchVolumeTest extends EngineTestCase
{
    public function test_an_actor_gets_one_volume_however_often_it_is_asked_for(): void
    {
        $actorId = $this->actor()->actorId();

        $this->recordEvents();

        $first = $this->dispatch(new ReserveScratchVolumeCommand($actorId));
        $second = $this->dispatch(new ReserveScratchVolumeCommand($actorId));

        $this->assertSame($actorId, $first->actorId);
        $this->assertSame($first->id, $second->id);
        $this->assertRaisedTimes(ScratchVolumeCreated::class, 1);
    }
}
