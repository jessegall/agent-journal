<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Pages;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Http\Actions\ReaderActionAddress;
use Domain\Projects\Commands\RecordUnknownVolumes\RecordUnknownVolumesCommand;
use Domain\Projects\Commands\StartInstallationInspection\StartInstallationInspectionCommand;
use Domain\Projects\Data\RecordUnknownVolumesData;
use Domain\Projects\Enums\VolumeFault;
use Domain\Projects\Http\Pages\UnusedFilesPage;
use Inertia\Testing\AssertableInertia;

#[Tests(UnusedFilesPage::class)]
final class UnusedFilesPageTest extends EngineTestCase
{
    public function test_a_volume_that_needs_a_look_shows_with_its_reason_and_no_delete(): void
    {
        $this->actor();

        $data = RecordUnknownVolumesData::from([
            'volumes' => [
                [
                    'name' => 'journal-left',
                    'fault' => VolumeFault::NotRecorded,
                    'madeAt' => '2026-12-09T09:24:16Z',
                ],
            ],
        ]);

        $this->dispatch(new RecordUnknownVolumesCommand($data));

        $line = __('projects.unknown_volume.line', [
            'fault' => VolumeFault::NotRecorded->label(),
            'made_on' => '2026-12-09',
        ]);

        $this->get(route('projects.unused-files'))->assertInertia(static fn (AssertableInertia $page) => $page
            ->component('list/Index')
            ->where('results.items.0.label', 'journal-left')
            ->where('results.items.0.line', $line)
            ->where('results.items.0.actions', [])
            ->where('frame.actions.primary.href', ReaderActionAddress::withoutRecord(StartInstallationInspectionCommand::class)));
    }
}
