<?php

declare(strict_types=1);

namespace Tests\Mcp;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\DomainRegistry;
use App\Engine\DomainSwitches\Commands\UpdateDomainSwitch\UpdateDomainSwitchCommand;
use App\Engine\DomainSwitches\Data\UpdateDomainSwitchData;
use App\Engine\DomainSwitches\Jobs\ReloadServer;
use App\Engine\Publishing\AutomaticPublishing;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\Settings\Exceptions\SettingRefused;
use App\Engine\Settings\Models\SettingValue;
use App\Engine\Settings\SettingDeclarationRegistry;
use App\Mcp\JournalServer;
use App\Mcp\Tools\ResetSettingTool;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Machines\MachinesDomain;
use Domain\Machines\Support\ConnectDoors;
use Domain\Machines\Support\MachineNetwork;
use Domain\Memory\States\MemoryRootState;
use Illuminate\Support\Facades\Bus;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ResetSettingTool::class)]
final class ResetSettingToolTest extends EngineTestCase
{
    public function test_an_agent_puts_a_setting_back_to_its_default(): void
    {
        $this->actingOwner();

        $this->dispatch(new UpdateSettingCommand(MemoryRootState::TOOL_USES_BEFORE_MEMORY_REQUIRED, 5));

        JournalServer::tool(ResetSettingTool::class, ['key' => MemoryRootState::TOOL_USES_BEFORE_MEMORY_REQUIRED])
            ->assertHasNoErrors()
            ->assertSee(__('core.mcp.command_tool.done'));

        $this->assertDatabaseMissing('setting_values', ['key' => MemoryRootState::TOOL_USES_BEFORE_MEMORY_REQUIRED]);
    }

    public function test_an_agent_cannot_reset_a_setting_only_a_user_changes(): void
    {
        $this->actor();

        $refusal = SettingRefused::forUsers(AutomaticPublishing::SETTING);

        JournalServer::tool(ResetSettingTool::class, ['key' => AutomaticPublishing::SETTING])
            ->assertHasErrors([$refusal->getMessage()]);
    }

    #[TestWith([MachineNetwork::SETTING, 'network'])]
    #[TestWith([ConnectDoors::INTERNET, 'off'])]
    public function test_an_owners_agent_never_resets_a_door_for_machines(string $door, string $chosen): void
    {
        $this->actingOwner();
        $this->dispatch(new UpdateSettingCommand($door, $chosen));

        $this->asActor($this->agentOfActor(), function () use ($door): void {
            JournalServer::tool(ResetSettingTool::class, ['key' => $door])
                ->assertHasErrors([SettingRefused::forUsers($door)->getMessage()]);
        });

        $this->assertSame($chosen, SettingValue::query()->where('key', $door)->sole()->value);
    }

    public function test_an_agent_cannot_reset_a_door_while_its_domain_is_switched_off(): void
    {
        Bus::fake([ReloadServer::class]);

        $this->app->forgetInstance(CommandBus::class);

        $this->actingOwner();
        $this->dispatch(new UpdateSettingCommand(ConnectDoors::INTERNET, 'off'));

        $key = DomainRegistry::keyOf($this->app->make(MachinesDomain::class));
        $this->dispatch(new UpdateDomainSwitchCommand($key, UpdateDomainSwitchData::new(false)));

        $this->app->forgetInstance(DomainRegistry::class);
        $this->app->forgetInstance(SettingDeclarationRegistry::class);

        $this->asActor($this->agentOfActor(), function (): void {
            JournalServer::tool(ResetSettingTool::class, ['key' => ConnectDoors::INTERNET])
                ->assertHasErrors([SettingRefused::undeclared(ConnectDoors::INTERNET)->getMessage()]);
        });

        $this->assertSame('off', SettingValue::query()->where('key', ConnectDoors::INTERNET)->sole()->value);
    }

    /**
     * The actor id of a new agent of the acting user.
     */
    private function agentOfActor(): string
    {
        $data = CreateAgentData::new(driver: StreamJsonDriver::class, model: 'haiku', effort: 'low', name: 'Ada');

        return $this->dispatch(new CreateAgentCommand($this->accountId(), $data))->actorId;
    }
}
