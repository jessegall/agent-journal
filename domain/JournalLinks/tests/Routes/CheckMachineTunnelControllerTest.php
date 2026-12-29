<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Routes;

use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use Domain\JournalLinks\Http\Controllers\CheckMachineTunnelController;
use Domain\JournalLinks\Support\MachineTunnel;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CheckMachineTunnelController::class)]
final class CheckMachineTunnelControllerTest extends EngineTestCase
{
    public function test_the_tunnel_remains_closed_to_machines_until_the_owner_turns_it_on(): void
    {
        $this->get('/machine-tunnel/check')->assertNotFound();

        $this->dispatch(new UpdateSettingCommand(MachineTunnel::SETTING, true));
        $this->get('/machine-tunnel/check')->assertNoContent();

        $this->dispatch(new UpdateSettingCommand(MachineTunnel::SETTING, false));
        $this->get('/machine-tunnel/check')->assertNotFound();
    }

    public function test_the_tunnel_check_limits_requests(): void
    {
        $this->dispatch(new UpdateSettingCommand(MachineTunnel::SETTING, true));

        for ($number = 0; $number < 60; $number++) {
            $this->get('/machine-tunnel/check')->assertNoContent();
        }

        $this->expectException(ThrottleRequestsException::class);

        $this->get('/machine-tunnel/check');
    }
}
