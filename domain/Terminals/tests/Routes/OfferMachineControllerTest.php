<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Routes;

use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use Domain\Terminals\Http\Controllers\OfferMachineController;
use Domain\Terminals\Models\Machine;
use Domain\Terminals\Support\MachineNetwork;
use Inertia\Support\SessionKey;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\WritesUpdaterReports;

#[TestSubject(OfferMachineController::class)]
final class OfferMachineControllerTest extends EngineTestCase
{
    use WritesUpdaterReports;

    public function test_a_user_gets_the_line_to_paste_once(): void
    {
        config(['app.url' => 'https://journal.example']);
        $this->actor();

        $this->from('/settings/machines')->post('/settings/machines/line')->assertRedirect('/settings/machines');

        $code = Machine::query()->sole()->oneTimeCode()->get();
        $line = session(SessionKey::FLASH_DATA)[OfferMachineController::FLASH];

        $this->assertStringContainsString('https://journal.example/connect/'.$code, $line);
        $this->assertStringContainsString('&& sh "$file"', $line);
    }

    public function test_a_visitor_cannot_make_a_connection_line(): void
    {
        $this->withExceptionHandling();

        $this->post('/settings/machines/line')->assertRedirect(route('login'));

        $this->assertSame(0, Machine::query()->count());
    }

    public function test_a_network_line_encodes_the_same_pin_for_name_and_number(): void
    {
        config(['app.url' => 'http://localhost:54700']);
        $this->reportFolder();
        $this->actingOwner();
        $this->dispatch(new UpdateSettingCommand(MachineNetwork::SETTING, 'network'));
        $pin = 'sha256//'.base64_encode(str_repeat('x', 32));
        $report = json_encode([
            'name' => 'Ada.local',
            'ip' => '192.168.10.2',
            'pin' => $pin,
            'reportedAt' => now()->getTimestamp(),
        ], JSON_THROW_ON_ERROR);
        $this->writeReport('machine-network-report', $report);

        $this->from('/settings/machines')->post('/settings/machines/line')->assertRedirect('/settings/machines');

        $line = session(SessionKey::FLASH_DATA)[OfferMachineController::FLASH];
        $this->assertStringContainsString('https://Ada.local:54719/connect/', $line);
        $this->assertStringContainsString('https://192.168.10.2:54719/connect/', $line);
        $this->assertSame(2, substr_count($line, "--pinnedpubkey '{$pin}'"));
    }
}
