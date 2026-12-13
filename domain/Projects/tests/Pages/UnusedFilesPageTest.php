<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Pages;

use App\Engine\Projects\Commands\CleanProjectLeftover\CleanProjectLeftoverCommand;
use App\Engine\Projects\Commands\CreateProjectLeftover\CreateProjectLeftoverCommand;
use App\Engine\Projects\Data\CreateProjectLeftoverData;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Http\Actions\ReaderActionAddress;
use Domain\Projects\Commands\RecordUnusedVolumes\RecordUnusedVolumesCommand;
use Domain\Projects\Commands\StartInstallationInspection\StartInstallationInspectionCommand;
use Domain\Projects\Data\RecordUnusedVolumesData;
use Domain\Projects\Enums\VolumeFault;
use Domain\Projects\Http\Pages\UnusedFilesPage;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;

#[Tests(UnusedFilesPage::class)]
final class UnusedFilesPageTest extends EngineTestCase
{
    public function test_a_volume_that_needs_a_look_shows_with_its_reason_and_no_delete(): void
    {
        $this->actor();

        $data = RecordUnusedVolumesData::from([
            'volumes' => [
                [
                    'name' => 'journal-left',
                    'fault' => VolumeFault::NotRecorded,
                    'madeAt' => '2026-12-09T09:24:16Z',
                ],
            ],
        ]);

        $this->dispatch(new RecordUnusedVolumesCommand($data));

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

    public function test_a_deleted_project_still_being_cleaned_up_is_named_until_it_is_clean(): void
    {
        $this->actor();

        $data = CreateProjectLeftoverData::from([
            'projectName' => 'Atlas',
            'projectNumber' => 3,
            'backups' => [],
            'volumes' => [],
            'folderGrants' => [],
        ]);

        $projectId = Str::lower((string) Str::ulid());
        $deleted = $this->dispatch(new CreateProjectLeftoverCommand($projectId, $data));
        $named = __('projects.pages.unused_files.leftover', ['name' => 'Atlas', 'number' => 3]);
        $note = __('projects.pages.unused_files.leftovers', ['projects' => $named]);

        $this->get(route('projects.unused-files'))->assertInertia(static fn (AssertableInertia $page) => $page
            ->where('frame.note', $note));

        $this->dispatch(new CleanProjectLeftoverCommand($deleted->id));

        $this->get(route('projects.unused-files'))->assertInertia(static fn (AssertableInertia $page) => $page
            ->where('frame.note', null));
    }

    public function test_each_group_shows_only_the_volumes_of_that_group(): void
    {
        $this->actor();

        $data = RecordUnusedVolumesData::from([
            'volumes' => [
                [
                    'name' => 'journal-copy',
                    'fault' => VolumeFault::NotCurrent,
                    'madeAt' => '2026-12-09T09:24:16Z',
                ],
                [
                    'name' => 'journal-probe',
                    'fault' => VolumeFault::LeftAfterWork,
                    'madeAt' => '2026-12-09T09:24:16Z',
                ],
                [
                    'name' => 'journal-other',
                    'fault' => VolumeFault::NotRecorded,
                    'madeAt' => '2026-12-09T09:24:16Z',
                ],
            ],
        ]);

        $this->dispatch(new RecordUnusedVolumesCommand($data));

        foreach ([
            'lost' => 'journal-copy',
            'remakeable' => 'journal-probe',
            'unrecognised' => 'journal-other',
        ] as $group => $name) {
            $this->get(route('projects.unused-files', ['filter' => $group]))->assertInertia(static fn (AssertableInertia $page) => $page
                ->has('results.items', 1)
                ->where('results.items.0.label', $name));
        }
    }
}
