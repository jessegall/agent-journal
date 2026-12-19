<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Commands\RecordUnusedVolumes\RecordUnusedVolumesCommand;
use Domain\Projects\Data\RecordUnusedVolumesData;
use Domain\Projects\Enums\VolumeFault;

#[CommandTest(RecordUnusedVolumesCommand::class)]
final class RecordUnusedVolumesTest extends EngineTestCase
{
    public function test_the_list_is_what_the_last_inspection_found(): void
    {
        $this->actor();

        $this->record([
            'journal-a' => VolumeFault::NotRecorded,
            'journal-b' => VolumeFault::NotRecorded,
        ]);

        $this->record(['journal-b' => VolumeFault::WrongLabels]);

        $this->assertDatabaseCount('unused_volumes', 1);

        $this->assertDatabaseHas('unused_volumes', [
            'name' => 'journal-b',
            'fault' => 'other-labels',
        ]);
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

        $this->dispatch(new RecordUnusedVolumesCommand(RecordUnusedVolumesData::from(['volumes' => $volumes])));
    }
}
