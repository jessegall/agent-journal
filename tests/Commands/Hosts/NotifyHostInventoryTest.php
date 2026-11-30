<?php

declare(strict_types=1);

namespace Tests\Commands\Hosts;

use App\Hosts\Commands\ClaimHostInstructions\ClaimHostInstructionsCommand;
use App\Hosts\Commands\NotifyHostInventory\NotifyHostInventoryCommand;
use App\Hosts\Commands\ReserveHostDriverImages\ReserveHostDriverImagesCommand;
use App\Hosts\Commands\SendHostKeys\SendHostKeysCommand;
use App\Hosts\Enums\DriverImageStatus;
use App\Hosts\Enums\HostInstructionStatus;
use App\Hosts\Enums\HostProcessStatus;
use App\Hosts\Exceptions\HostProtocolUnsupported;
use App\Hosts\Protocol\HostInstructionType;
use App\Hosts\Protocol\HostProcessReportType;
use App\Hosts\Protocol\HostProcessType;
use App\Hosts\Protocol\HostProtocolVersion;
use App\Hosts\Protocol\HostRefusal;
use App\Hosts\Protocol\Payloads\HostInventoryPayload;
use App\Models\Agents\AgentSession;
use App\Models\Hosts\HostInstruction;
use App\Models\Projects\HostDriverImage;
use App\Values\HostInstructionSource;
use App\Values\RowGuard;
use Carbon\CarbonImmutable;
use Tests\Support\Agents\TestAgent;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\Hosts\TestEnrolledHost;
use Tests\Support\Hosts\TestHostInstruction;
use Tests\Support\Hosts\TestHostProcess;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * After a host started, a process it still runs is kept, one it no longer holds is lost, one opened after its
 * inventory was built is left alone and its claimed opening offered again, a container no live process runs in is
 * removed, and every input instruction it had claimed is refused host_restarted.
 */
#[TestsCommand(NotifyHostInventoryCommand::class)]
final class NotifyHostInventoryTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_held_processes_are_kept_missing_ones_lost_newer_ones_offered_again_and_claimed_keys_refused(): void
    {
        $this->journal
            ->enrollHost('Mac', [base_path()])
            ->host('Mac', fn (TestEnrolledHost $mac) => $mac->openProcess('kept')->openProcess('gone'))
            ->hostProcess('kept', fn (TestHostProcess $kept) => $kept->report(HostProcessReportType::Running))
            ->hostProcess('gone', fn (TestHostProcess $gone) => $gone->report(HostProcessReportType::Running));
        [$goneOpen] = $this->journal->hostInstructionsOf('gone');
        $this->journal->hostInstruction($goneOpen, fn (TestHostInstruction $instruction) => $instruction
            ->answer())->host('Mac', fn (TestEnrolledHost $mac) => $mac->openProcess('newer'));
        $hostId = $this->journal->hostCalled('Mac')->hostId;
        $kept = $this->journal->hostProcessCalled('kept')->id;
        $keys = new SendHostKeysCommand($kept, 'hi', new RowGuard(0, 0, 'rows'), 0, HostInstructionSource::fromJournal());
        $keysId = $this->journal->asSystem($keys);
        $this->journal->asSystem(new ClaimHostInstructionsCommand($hostId, 50));
        $inventory = HostInventoryPayload::from([
            'protocol' => 1,
            'release' => '6.0.0',
            'answered_through' => $goneOpen->id,
            'capabilities' => [],
            'processes' => [[
                'process_id' => $kept,
                'identity' => 'pid:kept',
                'is_alive' => true,
                'is_terminal_held' => false,
                'spool_offset' => 0,
            ]],
        ]);

        $this->journal->asSystem(new NotifyHostInventoryCommand($hostId, $inventory));

        $refused = HostInstruction::query()->whereKey($keysId)->sole();
        [$newerOpen] = $this->journal->hostInstructionsOf('newer');
        $this->journal->assertResult(
            [
                HostProcessStatus::Running,
                HostProcessStatus::Lost,
                HostProcessStatus::Ordered,
                HostInstructionStatus::Refused,
                HostRefusal::HostRestarted,
                HostInstructionStatus::Pending,
            ],
            [
                $this->journal->hostProcessCalled('kept')->status,
                $this->journal->hostProcessCalled('gone')->status,
                $this->journal->hostProcessCalled('newer')->status,
                $refused->status,
                $refused->refusal,
                $newerOpen->status,
            ],
        );
    }

    public function test_a_container_no_live_process_runs_in_is_removed_and_the_one_a_live_process_owns_stays(): void
    {
        $this->journal
            ->enrollHost('Mac', [base_path()])
            ->host('Mac', fn (TestEnrolledHost $mac) => $mac->openProcess('owned'))
            ->hostProcess('owned', fn (TestHostProcess $owned) => $owned->report(HostProcessReportType::Running));
        $owned = $this->journal->hostProcessCalled('owned');
        $inventory = HostInventoryPayload::from([
            'protocol' => 1,
            'release' => '6.0.0',
            'capabilities' => [],
            'processes' => [[
                'process_id' => $owned->id,
                'identity' => 'container:owned',
                'is_alive' => true,
                'is_terminal_held' => false,
                'spool_offset' => 0,
            ]],
            'containers' => [$owned->container_name, 'journal-process-crashed'],
        ]);

        $this->journal->asSystem(new NotifyHostInventoryCommand($owned->host_id, $inventory));

        $removed = array_map(
            fn (HostInstruction $removal) => $this->journal->payloadOf($removal)['container'],
            array_values(array_filter(
                $this->journal->hostInstructionsOn('Mac'),
                fn (HostInstruction $instruction) => $instruction->type === HostInstructionType::Remove,
            )),
        );
        $this->journal->assertResult(
            [['journal-process-crashed'], HostProcessStatus::Running],
            [$removed, $owned->refresh()->status],
        );
    }

    public function test_a_restarted_host_still_holding_an_ended_sessions_process_has_its_container_removed(): void
    {
        $this->journal->owner()->showDriverArrangements()->idleAgent('Ava')->enrollHost('Mac', [base_path()])
            ->chooseActiveAccount('claude-code', 'Work', '/journal/accounts/work')
            ->withAgent('Ava', fn (TestAgent $ava) => $ava->openRuntime('Mac', base_path()));
        $opened = $this->journal->openedRuntimeOf('Ava');
        $this->journal->host('Mac', fn (TestEnrolledHost $mac) => $mac->openProcess('fenced', runtimeId: $opened->runtimeId))
            ->hostProcess('fenced', fn (TestHostProcess $fenced) => $fenced->report(HostProcessReportType::Running));
        $fenced = $this->journal->hostProcessCalled('fenced');
        AgentSession::query()->findOrFail($opened->sessionId)
            ->endUnconfirmedWithEvidenceAt(CarbonImmutable::now(), 'its host went silent');
        $inventory = HostInventoryPayload::from([
            'protocol' => 1,
            'release' => '6.0.0',
            'capabilities' => [],
            'processes' => [[
                'process_id' => $fenced->id,
                'identity' => 'container:fenced',
                'is_alive' => true,
                'is_terminal_held' => false,
                'spool_offset' => 0,
            ]],
            'containers' => [$fenced->container_name],
        ]);

        $this->journal->asSystem(new NotifyHostInventoryCommand($fenced->host_id, $inventory));

        $removed = array_map(
            fn (HostInstruction $removal) => $this->journal->payloadOf($removal)['container'],
            array_values(array_filter(
                $this->journal->hostInstructionsOn('Mac'),
                fn (HostInstruction $instruction) => $instruction->type === HostInstructionType::Remove,
            )),
        );
        $this->assertSame([$fenced->container_name], $removed);
    }

    public function test_a_pipe_whose_host_holds_less_output_than_it_sent_is_lost(): void
    {
        $this->journal
            ->enrollHost('Mac', [base_path()])
            ->host('Mac', fn (TestEnrolledHost $mac) => $mac->openProcess('turn', HostProcessType::Pipe))
            ->hostProcess('turn', fn (TestHostProcess $turn) => $turn
                ->report(HostProcessReportType::Running)->printOnPipe("{\"type\":\"system\"}\n"));
        $process = $this->journal->hostProcessCalled('turn');
        $inventory = HostInventoryPayload::from([
            'protocol' => 1,
            'release' => '6.0.0',
            'capabilities' => [],
            'processes' => [[
                'process_id' => $process->id,
                'identity' => 'pid:turn',
                'is_alive' => true,
                'is_terminal_held' => false,
                'spool_offset' => 0,
            ]],
        ]);

        $this->journal->asSystem(new NotifyHostInventoryCommand($process->host_id, $inventory));

        $this->journal->assertResult(
            [HostProcessStatus::Lost, 'the host restarted without the output it had already sent'],
            [$process->refresh()->status, $process->exit_evidence],
        );
    }

    public function test_a_host_that_names_no_protocol_is_told_to_update(): void
    {
        $this->journal->enrollHost('Mac', [base_path()]);
        $inventory = HostInventoryPayload::from([
            'protocol' => 0,
            'release' => '5.9.0',
            'capabilities' => [],
            'processes' => [],
        ]);

        $this->journal->assertRefused(
            HostProtocolUnsupported::class,
            fn () => $this->journal->asSystem(new NotifyHostInventoryCommand(
                $this->journal->hostCalled('Mac')->hostId,
                $inventory,
            )),
        );
    }

    public function test_a_restarted_host_allows_its_ready_driver_images_again_before_any_start_uses_them(): void
    {
        $this->journal->enrollContainedHost('Box', [base_path()]);
        $hostId = $this->journal->hostCalled('Box')->hostId;
        $this->journal->asSystem(new ReserveHostDriverImagesCommand($hostId));
        $image = HostDriverImage::query()->where('host_id', $hostId)->firstOrFail();
        $image->startAttempt('build-1');
        $image->built('sha256:'.str_repeat('3', 64));
        $image->orderedIn('allow-1');
        $image->acknowledged();
        $image->markChecksSent('check-1');
        $image->checked();

        $this->journal->asSystem(new NotifyHostInventoryCommand($hostId, HostInventoryPayload::from([
            'protocol' => HostProtocolVersion::CURRENT,
            'release' => '6.0.0',
            'capabilities' => [],
            'processes' => [],
        ])));

        $image->refresh();
        $this->journal->assertResult([DriverImageStatus::Allowing, null], [$image->status, $image->allow_instruction_id]);
    }

    public function test_a_restarted_host_allows_again_an_image_whose_checks_it_held_when_it_stopped(): void
    {
        $this->journal->enrollContainedHost('Box', [base_path()]);
        $hostId = $this->journal->hostCalled('Box')->hostId;
        $this->journal->asSystem(new ReserveHostDriverImagesCommand($hostId));
        $image = HostDriverImage::query()->where('host_id', $hostId)->firstOrFail();
        $image->startAttempt('build-1');
        $image->built('sha256:'.str_repeat('3', 64));
        $image->orderedIn('allow-1');
        $image->acknowledged();
        $image->markChecksSent('check-1');

        $this->journal->asSystem(new NotifyHostInventoryCommand($hostId, HostInventoryPayload::from([
            'protocol' => HostProtocolVersion::CURRENT,
            'release' => '6.0.0',
            'capabilities' => [],
            'processes' => [],
        ])));

        $image->refresh();
        $this->journal->assertResult([DriverImageStatus::Allowing, null], [$image->status, $image->allow_instruction_id]);
    }

    public function test_an_image_refused_under_one_host_release_is_checked_again_once_the_host_runs_another(): void
    {
        $this->journal->enrollContainedHost('Box', [base_path()]);
        $hostId = $this->journal->hostCalled('Box')->hostId;
        $inventory = fn (string $release) => new NotifyHostInventoryCommand($hostId, HostInventoryPayload::from([
            'protocol' => HostProtocolVersion::CURRENT,
            'release' => $release,
            'capabilities' => [],
            'processes' => [],
        ]));
        $this->journal->asSystem($inventory('6.0.0'));
        $this->journal->asSystem(new ReserveHostDriverImagesCommand($hostId));
        $image = HostDriverImage::query()->where('host_id', $hostId)->firstOrFail();
        $image->refuse('the image probe found no image');

        $this->journal->asSystem($inventory('6.0.0'));
        $sameRelease = [$image->refresh()->status, $image->refused_release];
        $this->journal->asSystem($inventory('6.0.1'));

        $this->journal->assertResult(
            [[DriverImageStatus::Refused, '6.0.0'], DriverImageStatus::Pending, null, 0],
            [$sameRelease, $image->refresh()->status, $image->refusal, $image->failures],
        );
    }
}
