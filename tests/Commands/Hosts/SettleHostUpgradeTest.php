<?php

declare(strict_types=1);

namespace Tests\Commands\Hosts;

use App\Events\Connections\HostReleaseRecorded;
use App\Events\Connections\HostUpgradeFailed;
use App\Hosts\Commands\NotifyHostInventory\NotifyHostInventoryCommand;
use App\Hosts\Commands\SettleHostUpgrade\SettleHostUpgradeCommand;
use App\Hosts\Commands\UpgradeHost\UpgradeHostCommand;
use App\Hosts\Protocol\HostRefusal;
use App\Hosts\Protocol\Payloads\HostInventoryPayload;
use App\Models\Projects\Host;
use Illuminate\Support\Facades\Event;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\Hosts\TestHostInstruction;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * A refused upgrade instruction fails the host's upgrade with its reason; a done one waits for the new release's inventory,
 * which ends the upgrade.
 */
#[TestsCommand(SettleHostUpgradeCommand::class)]
final class SettleHostUpgradeTest extends TestCase
{
    use RefreshHookDatabase;

    private const string RELEASE = '6.1.0';

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->publishRelease(self::RELEASE)->enrollHost('Mac', [base_path()]);
        $this->journal->asSystem(new UpgradeHostCommand($this->journal->hostCalled('Mac')->hostId, self::RELEASE));
    }

    public function test_a_refused_instruction_fails_the_upgrade_with_the_hosts_reason(): void
    {
        $this->journal->hostInstruction($this->journal->hostInstructionsOn('Mac')[0], fn (TestHostInstruction $instruction) => $instruction
            ->refuse(HostRefusal::NotAdmitted));

        $this->journal->assertResult(
            [null, 'The host refused the upgrade: not_admitted.'],
            [$this->host()->upgrade_release, $this->host()->upgrade_failure],
        );
    }

    public function test_a_done_instruction_waits_until_the_inventory_names_the_new_release(): void
    {
        $this->journal->hostInstruction($this->journal->hostInstructionsOn('Mac')[0], fn (TestHostInstruction $instruction) => $instruction
            ->answerWith(['release' => self::RELEASE]));
        $waiting = $this->host()->upgrade_release;
        $this->journal->asSystem(new NotifyHostInventoryCommand($this->host()->id, $this->inventory()));

        $this->journal->assertResult(
            [self::RELEASE, null, self::RELEASE, null],
            [$waiting, $this->host()->upgrade_release, $this->host()->release, $this->host()->upgrade_failure],
        );
    }

    public function test_the_awaited_release_carries_its_instruction_and_another_release_carries_none(): void
    {
        $recorded = [];
        Event::listen(HostReleaseRecorded::class, function (HostReleaseRecorded $fact) use (&$recorded): void {
            $recorded[] = [$fact->release, $fact->matchedInstructionId];
        });
        $awaited = $this->host()->upgrade_instruction_id;

        $this->journal->asSystem(new NotifyHostInventoryCommand($this->host()->id, $this->inventory('6.0.9')));
        $this->journal->asSystem(new NotifyHostInventoryCommand($this->host()->id, $this->inventory(self::RELEASE)));

        $this->assertNotNull($awaited);
        $this->assertSame([['6.0.9', null], [self::RELEASE, $awaited]], $recorded);
        $this->assertNull($this->host()->upgrade_instruction_id);
    }

    public function test_a_refusal_names_its_instruction_and_release(): void
    {
        $failed = [];
        Event::listen(HostUpgradeFailed::class, function (HostUpgradeFailed $fact) use (&$failed): void {
            $failed[] = [$fact->instructionId, $fact->release];
        });
        $instruction = $this->journal->hostInstructionsOn('Mac')[0];

        $this->journal->hostInstruction($instruction, fn (TestHostInstruction $refused) => $refused
            ->refuse(HostRefusal::NotAdmitted));

        $this->assertSame([[$instruction->id, self::RELEASE]], $failed);
    }

    public function test_a_late_refusal_of_an_instruction_the_host_no_longer_awaits_changes_nothing(): void
    {
        $old = $this->journal->hostInstructionsOn('Mac')[0];
        $this->journal->asSystem(new UpgradeHostCommand($this->host()->id, self::RELEASE));
        $current = $this->host()->upgrade_instruction_id;

        $this->journal->hostInstruction($old, fn (TestHostInstruction $refused) => $refused
            ->refuse(HostRefusal::NotAdmitted));

        $this->assertNotSame($old->id, $current);
        $this->journal->assertResult(
            [self::RELEASE, $current, null],
            [$this->host()->upgrade_release, $this->host()->upgrade_instruction_id, $this->host()->upgrade_failure],
        );
    }

    private function host(): Host
    {
        return Host::query()->whereKey($this->journal->hostCalled('Mac')->hostId)->sole();
    }

    private function inventory(string $release = self::RELEASE): HostInventoryPayload
    {
        return HostInventoryPayload::from([
            'protocol' => 1,
            'release' => $release,
            'capabilities' => [],
            'processes' => [],
        ]);
    }
}
