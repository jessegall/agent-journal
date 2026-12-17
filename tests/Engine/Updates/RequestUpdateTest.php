<?php

declare(strict_types=1);

namespace Tests\Engine\Updates;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use App\Engine\Updates\Commands\RequestUpdate\RequestUpdateCommand;
use App\Engine\Updates\Events\UpdateChanged;

#[CommandTest(RequestUpdateCommand::class)]
final class RequestUpdateTest extends EngineTestCase
{
    public function test_a_request_is_written_for_the_updater_and_raised_for_the_open_pages_at_once(): void
    {
        $folder = sys_get_temp_dir().'/journal-updates-'.bin2hex(random_bytes(4));

        config(['journal.updates.folder' => $folder]);

        $this->recordEvents();

        $this->dispatch(new RequestUpdateCommand());

        $this->assertFileExists("{$folder}/request");
        $this->assertRaisedTimes(UpdateChanged::class, 1);
    }
}
