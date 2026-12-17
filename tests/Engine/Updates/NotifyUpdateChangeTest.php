<?php

declare(strict_types=1);

namespace Tests\Engine\Updates;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use App\Engine\Updates\Commands\NotifyUpdateChange\NotifyUpdateChangeCommand;
use App\Engine\Updates\Events\UpdateChanged;

#[CommandTest(NotifyUpdateChangeCommand::class)]
final class NotifyUpdateChangeTest extends EngineTestCase
{
    public function test_a_change_of_the_update_is_raised_for_the_open_pages(): void
    {
        $this->recordEvents();

        $this->dispatch(new NotifyUpdateChangeCommand());

        $this->assertRaisedTimes(UpdateChanged::class, 1);
    }
}
