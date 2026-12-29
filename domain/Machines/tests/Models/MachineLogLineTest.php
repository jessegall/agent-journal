<?php

declare(strict_types=1);

namespace Domain\Machines\Tests\Models;

use App\Engine\Options\Some;
use App\Engine\Pruning\RecordPruner;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use Domain\Machines\Commands\RecordMachineConnection\RecordMachineConnectionCommand;
use Domain\Machines\Commands\RecordMachineTwice\RecordMachineTwiceCommand;
use Domain\Machines\Commands\RemoveMachine\RemoveMachineCommand;
use Domain\Machines\Data\MachineConnectionData;
use Domain\Machines\Data\MachineTwiceData;
use Domain\Machines\Enums\MachineLogType;
use Domain\Machines\Models\MachineLogLine;
use Domain\Machines\Tests\Concerns\ReachesConnectionService;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(MachineLogLine::class)]
final class MachineLogLineTest extends EngineTestCase
{
    use ReachesConnectionService;

    public function test_allowed_connected_refused_and_removed_are_kept_without_a_key_or_a_code(): void
    {
        $this->actor();
        $this->openSecureJournal();
        $this->reachConnectionService();

        $machineId = $this->processMachine()->id;

        $this->connect($machineId);
        $this->dispatch(new RecordMachineTwiceCommand(new Some($machineId), new MachineTwiceData('front', 'unknown')));
        $this->dispatch(new RemoveMachineCommand($machineId));

        $lines = MachineLogLine::query()->oldest('id')->get();

        $kept = [
            MachineLogType::Allowed,
            MachineLogType::Connected,
            MachineLogType::Refused,
            MachineLogType::RemovedUnclean,
        ];

        $this->assertEqualsCanonicalizing($kept, $lines->map->type->all());
        $this->assertStringNotContainsString(hash('sha256', 'tower'), $lines->toJson());
    }

    public function test_the_same_line_counts_up_and_only_the_newest_of_all_machines_are_kept(): void
    {
        $this->actingOwner();
        $this->openSecureJournal();
        $this->reachConnectionService();

        $first = $this->processMachine()->id;
        $second = $this->processMachine('rack', 'Rack')->id;

        foreach (range(1, 10) as $ignored) {
            $this->connect($first);
        }

        $this->assertSame(10, MachineLogLine::query()->where('type', MachineLogType::Connected)->sole()->times);

        $this->travel(1)->seconds();
        $this->connect($second);
        $this->dispatch(new UpdateSettingCommand(MachineLogLine::KEPT, 1));
        $this->app->call($this->app->make(RecordPruner::class));

        $this->assertSame($second, MachineLogLine::query()->sole()->machine_id->get());
    }

    private function connect(string $machineId): void
    {
        $data = MachineConnectionData::validateAndCreate([
            'door' => 'network', 'caller' => '192.168.1.9', 'version' => '1.0.0', 'protocol' => 1,
            'system' => 'linux-arm', 'docker' => 'on', 'places' => 2, 'memoryBytes' => 1, 'diskBytes' => 1,
            'hasYes' => true,
        ]);

        $this->dispatch(new RecordMachineConnectionCommand(new Some($machineId), $data));
    }
}
