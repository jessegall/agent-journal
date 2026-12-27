<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Support;

use App\Engine\Options\Some;
use Domain\Projects\Commands\RecordProjectBundle\RecordProjectBundleCommand;
use Domain\Projects\Data\BundleManifestData;
use Domain\Projects\Dto\PackedBundle;
use Domain\Terminals\Commands\ReportMachine\ReportMachineCommand;
use Domain\Terminals\Data\MachineReadingData;
use Domain\Terminals\Enums\MachineAgentState;
use Domain\Terminals\Models\MachineAgent;
use Domain\Terminals\Support\MachineProjectFiles;
use Domain\Terminals\Tests\Concerns\OffersMachines;
use Domain\Terminals\Tests\Concerns\StartsTerminalChats;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(MachineProjectFiles::class)]
final class MachineProjectFilesTest extends EngineTestCase
{
    use OffersMachines;
    use StartsTerminalChats;

    public function test_the_worker_is_given_the_exact_checked_copy_and_its_own_return_bundle(): void
    {
        $parent = $this->startedChat();
        $machine = $this->onlineMachine();
        $command = $this->startOnMachine($machine, $parent);

        $this->asActor($parent->actorId, fn () => $this->dispatch($command));

        $work = MachineAgent::query()->sole();
        $report = $this->machineReading(str_repeat('a', 32));
        $reading = MachineReadingData::validateAndCreate($report);
        $key = $this->machineKey($machine->id);
        $poll = new ReportMachineCommand($machine->id, $key, $reading);

        $this->assertTrue($this->dispatch($poll)->start->isEmpty());

        $manifest = BundleManifestData::validateAndCreate(['bytes' => 3, 'digest' => hash('sha256', 'git')]);
        $commit = str_repeat('1', 40);
        $result = new Some(new PackedBundle($commit, $manifest));
        $bundleId = $work->outbound_bundle_id->get();

        $this->dispatch(new RecordProjectBundleCommand($work->project_id, $bundleId, $result));

        $reply = $this->dispatch($poll);
        $copy = $reply->project->get();

        $this->assertSame($commit, $copy->commit);
        $this->assertSame($manifest->digest, $copy->digest);
        $this->assertSame($bundleId, $copy->bundleId);
        $this->assertSame($work->return_bundle_id->get(), $copy->returnId);
        $this->assertSame($work->startData()->session, $reply->start->get()->session);
        $this->assertSame(MachineAgentState::Ready, $work->refresh()->state);
    }
}
