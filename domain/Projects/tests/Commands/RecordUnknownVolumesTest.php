<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Commands;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Commands\RecordUnknownVolumes\RecordUnknownVolumesCommand;
use Domain\Projects\Data\RecordUnknownVolumesData;
use Domain\Projects\Enums\VolumeFault;

#[Tests(RecordUnknownVolumesCommand::class)]
final class RecordUnknownVolumesTest extends EngineTestCase
{
    public function test_the_list_is_what_the_last_inspection_found(): void
    {
        $this->actor();

        $this->record(['journal-a' => VolumeFault::NotRecorded, 'journal-b' => VolumeFault::NotRecorded]);
        $this->record(['journal-b' => VolumeFault::WrongLabels]);

        $this->assertDatabaseCount('unknown_volumes', 1);
        $this->assertDatabaseHas('unknown_volumes', ['name' => 'journal-b', 'fault' => 'other-labels']);
    }

    /**
     * Records these volumes, each with its fault.
     *
     * @param  array<string, VolumeFault>  $faults
     */
    private function record(array $faults): void
    {
        $volumes = [];

        foreach ($faults as $name => $fault) {
            $volumes[] = [
                'name' => $name,
                'fault' => $fault,
                'madeAt' => '2026-12-09T09:24:16Z',
            ];
        }

        $this->dispatch(new RecordUnknownVolumesCommand(RecordUnknownVolumesData::from(['volumes' => $volumes])));
    }
}
