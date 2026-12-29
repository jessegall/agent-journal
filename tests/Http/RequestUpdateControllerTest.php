<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Updates\Exceptions\UpdateRefused;
use App\Http\Controllers\Settings\RequestUpdateController;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RequestUpdateController::class)]
final class RequestUpdateControllerTest extends EngineTestCase
{
    public function test_update_now_writes_a_request_for_the_host_updater_and_goes_back_to_the_page(): void
    {
        $folder = sys_get_temp_dir().'/journal-updates-'.bin2hex(random_bytes(4));

        config(['journal.updates.folder' => $folder]);

        $this->actingOwner();

        $this->from(route('settings'))
            ->post(route('settings.updates.request'))
            ->assertRedirect(route('settings'));

        $this->assertFileExists("{$folder}/requests/request");
    }

    public function test_update_now_is_refused_while_an_update_runs(): void
    {
        $folder = sys_get_temp_dir().'/journal-updates-'.bin2hex(random_bytes(4));

        config(['journal.updates.folder' => $folder]);
        mkdir("{$folder}/reports", 0777, true);
        file_put_contents("{$folder}/reports/status", "running=yes\nresult=running\nbeat=".time()."\n");

        $this->actingOwner();

        $this->expectException(UpdateRefused::class);

        try {
            $this->from(route('settings'))->post(route('settings.updates.request'));
        } finally {
            $this->assertFileDoesNotExist("{$folder}/requests/request");
        }
    }
}
