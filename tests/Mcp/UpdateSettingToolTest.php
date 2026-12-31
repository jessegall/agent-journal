<?php

declare(strict_types=1);

namespace Tests\Mcp;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Publishing\AutomaticPublishing;
use App\Engine\Settings\Exceptions\SettingRefused;
use App\Engine\Settings\Models\SettingValue;
use App\Engine\Updates\UpdateFolder;
use App\Mcp\JournalServer;
use App\Mcp\Tools\UpdateSettingTool;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Machines\Support\ConnectDoors;
use Domain\Machines\Support\MachineNetwork;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(UpdateSettingTool::class)]
final class UpdateSettingToolTest extends EngineTestCase
{
    #[TestWith([UpdateFolder::AUTOMATIC])]
    #[TestWith([AutomaticPublishing::SETTING])]
    public function test_an_agent_cannot_turn_on_a_setting_only_a_user_changes(string $setting): void
    {
        $this->actor();

        $refusal = SettingRefused::forUsers($setting);

        JournalServer::tool(UpdateSettingTool::class, [
            'key' => $setting,
            'value' => 'true',
        ])
            ->assertHasErrors([$refusal->getMessage()]);
    }

    #[TestWith([MachineNetwork::SETTING, 'network'])]
    #[TestWith([ConnectDoors::INTERNET, 'off'])]
    public function test_an_owners_agent_never_changes_a_door_for_machines(string $door, string $value): void
    {
        $this->actingOwner();

        $this->asActor($this->agentOfActor(), function () use ($door, $value): void {
            JournalServer::tool(UpdateSettingTool::class, [
                'key' => $door,
                'value' => $value,
            ])->assertHasErrors([SettingRefused::forUsers($door)->getMessage()]);
        });

        $this->assertDatabaseMissing('setting_values', ['key' => $door]);
    }

    #[TestWith(['memory.review_marks', '5', [5]])]
    #[TestWith(['agents.tool_uses_before_classifying', '12', 12])]
    public function test_a_setting_takes_a_value_of_its_own_type(string $key, string $value, int|array $stored): void
    {
        $this->actingOwner();

        JournalServer::tool(UpdateSettingTool::class, [
            'key' => $key,
            'value' => $value,
        ])->assertHasNoErrors();

        $this->assertSame($stored, SettingValue::query()->where('key', $key)->sole()->value);
    }

    public function test_only_an_agent_that_works_for_an_owner_changes_a_setting(): void
    {
        $key = 'agents.tool_uses_before_classifying';
        $refusal = SettingRefused::forOwners($key)->getMessage();

        $this->actor();

        $this->asActor($this->agentOfActor(), function () use ($key, $refusal): void {
            JournalServer::tool(UpdateSettingTool::class, [
                'key' => $key,
                'value' => '12',
            ])->assertHasErrors([$refusal]);
        });

        $this->actingOwner();

        $this->asActor($this->agentOfActor(), function () use ($key): void {
            JournalServer::tool(UpdateSettingTool::class, [
                'key' => $key,
                'value' => '12',
            ])->assertHasNoErrors();
        });

        $this->assertSame(12, SettingValue::query()->where('key', $key)->sole()->value);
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
