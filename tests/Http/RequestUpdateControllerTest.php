<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use App\Http\Controllers\Settings\RequestUpdateController;

#[EngineTest(RequestUpdateController::class)]
final class RequestUpdateControllerTest extends EngineTestCase
{
    public function test_update_now_writes_a_request_for_the_host_updater_and_goes_back_to_the_panel(): void
    {
        $folder = sys_get_temp_dir().'/journal-updates-'.bin2hex(random_bytes(4));

        config(['journal.updates.folder' => $folder]);

        $this->actor();

        $this->from(route('settings.updates'))
            ->post(route('settings.updates.request'))
            ->assertRedirect(route('settings.updates'));

        $this->assertFileExists("{$folder}/request");
    }
}
