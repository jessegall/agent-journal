<?php

declare(strict_types=1);

namespace Tests\Commands\Hosts;

use App\Accounts\Enums\CommandEntry;
use App\Bus\Contracts\CommandBus;
use App\Bus\Exceptions\CommandNotRegistered;
use App\Bus\CommandEntrance;
use App\Hosts\Commands\NotifyHostInventory\NotifyHostInventoryCommand;
use App\Hosts\Commands\UpgradeIdleHost\UpgradeIdleHostCommand;
use App\Hosts\Exceptions\HostUpgradeRefused;
use App\Hosts\Protocol\HostInstructionType;
use App\Hosts\Protocol\Payloads\HostInventoryPayload;
use App\Models\Projects\Host;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\Hosts\TestEnrolledHost;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * An idle connected host on an older release gets one signed upgrade and the instruction's id; a host with a live
 * process, one already awaiting an upgrade, or a release the journal does not publish is refused with nothing
 * written, and no process opens while the upgrade is awaited (stories 'An owner clicks Fix twice', 'An owner
 * encounters a host with active work', 'An attacker forges a remedy or supplies shell text').
 */
#[TestsCommand(UpgradeIdleHostCommand::class)]
final class UpgradeIdleHostTest extends TestCase
{
    use RefreshHookDatabase;

    private const string RELEASE = '6.2.0';

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->publishRelease(self::RELEASE)->enrollHost('Mac', [base_path()]);
        $this->journal->asSystem(new NotifyHostInventoryCommand($this->hostId(), HostInventoryPayload::from([
            'protocol' => 1,
            'release' => '6.1.4',
            'capabilities' => [],
            'processes' => [],
        ])));
    }

    public function test_an_idle_host_gets_one_signed_upgrade_and_its_id(): void
    {
        $id = $this->journal->asSystem(new UpgradeIdleHostCommand($this->hostId(), self::RELEASE));

        $instructions = $this->journal->hostInstructionsOn('Mac');
        $payload = $this->journal->payloadOf($instructions[0]);
        $this->journal->assertResult(
            [1, HostInstructionType::Upgrade, $id, self::RELEASE, self::RELEASE, $id],
            [
                count($instructions),
                $instructions[0]->type,
                $instructions[0]->id,
                $payload['version'],
                $this->host()->upgrade_release,
                $this->host()->upgrade_instruction_id,
            ],
        );
    }

    public function test_a_second_request_finds_the_upgrade_awaited_and_is_refused(): void
    {
        $this->journal->asSystem(new UpgradeIdleHostCommand($this->hostId(), self::RELEASE));

        $this->journal->assertRefused(
            HostUpgradeRefused::class,
            fn () => $this->journal->asSystem(new UpgradeIdleHostCommand($this->hostId(), self::RELEASE)),
        );
        $this->assertCount(1, $this->journal->hostInstructionsOn('Mac'));
    }

    public function test_a_host_with_a_live_process_is_refused_and_nothing_is_written(): void
    {
        $this->journal->host('Mac', fn (TestEnrolledHost $mac) => $mac->openProcess('shell'));

        $this->journal->assertRefused(
            HostUpgradeRefused::class,
            fn () => $this->journal->asSystem(new UpgradeIdleHostCommand($this->hostId(), self::RELEASE)),
        );
        $this->assertSame([null, null], [$this->host()->upgrade_release, $this->host()->upgrade_instruction_id]);
        $this->assertSame([], $this->journal->hostInstructionsOn('Mac'));
    }

    public function test_a_release_the_journal_does_not_publish_is_refused(): void
    {
        $this->journal->assertRefused(
            HostUpgradeRefused::class,
            fn () => $this->journal->asSystem(new UpgradeIdleHostCommand($this->hostId(), '9.9.9')),
        );
        $this->assertNull($this->host()->upgrade_release);
    }

    public function test_no_process_opens_while_the_upgrade_is_awaited(): void
    {
        $this->journal->asSystem(new UpgradeIdleHostCommand($this->hostId(), self::RELEASE));

        $this->journal->assertRefused(
            HostUpgradeRefused::class,
            fn () => $this->journal->host('Mac', fn (TestEnrolledHost $mac) => $mac->openProcess('shell')),
        );
    }

    public function test_only_the_host_control_entry_admits_it(): void
    {
        $bus = $this->app->make(CommandBus::class);
        $command = new UpgradeIdleHostCommand($this->hostId(), self::RELEASE);

        $this->app->make(CommandEntrance::class)->through(CommandEntry::EngineMaintenance, fn () => $this->assertThrows(
            fn () => $bus->run($command),
            CommandNotRegistered::class,
        ));
        $this->assertNull($this->host()->upgrade_release);
    }

    private function hostId(): string
    {
        return $this->journal->hostCalled('Mac')->hostId;
    }

    private function host(): Host
    {
        return Host::query()->findOrFail($this->hostId());
    }
}
