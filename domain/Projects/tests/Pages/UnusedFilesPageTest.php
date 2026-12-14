<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Pages;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Http\Actions\ReaderActionAddress;
use Domain\Projects\Commands\CleanProjectLeftover\CleanProjectLeftoverCommand;
use Domain\Projects\Commands\DeleteProject\DeleteProjectCommand;
use Domain\Projects\Commands\RecordUnusedVolumes\RecordUnusedVolumesCommand;
use Domain\Projects\Commands\StartInstallationInspection\StartInstallationInspectionCommand;
use Domain\Projects\Data\DeleteProjectData;
use Domain\Projects\Data\RecordUnusedVolumesData;
use Domain\Projects\Enums\VolumeFault;
use Domain\Projects\Http\Pages\UnusedFilesPage;
use Domain\Projects\Jobs\RemoveProjectLeftover;
use Domain\Projects\Tests\Support\SeedsStorage;
use Illuminate\Support\Facades\Bus;
use Inertia\Testing\AssertableInertia;

#[Tests(UnusedFilesPage::class)]
final class UnusedFilesPageTest extends EngineTestCase
{
    use SeedsStorage;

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

        $address = ReaderActionAddress::withoutRecord(StartInstallationInspectionCommand::class, [
            'notice' => __('projects.pages.unused_files.checking'),
        ]);

        $this->get(route('projects.unused-files'))->assertInertia(static fn (AssertableInertia $page) => $page
            ->component('list/Index')
            ->where('results.items.0.label', 'journal-left')
            ->where('results.items.0.line', $line)
            ->where('results.items.0.actions', [])
            ->where('frame.actions.primary.href', $address));
    }

    public function test_a_deleted_project_still_being_cleaned_up_is_named_until_it_is_clean(): void
    {
        $this->actor();

        $project = $this->readyProject();

        Bus::fake([RemoveProjectLeftover::class]);

        $deleted = $this->dispatch(new DeleteProjectCommand($project->id, DeleteProjectData::from([])));
        $named = __('projects.pages.unused_files.leftover', ['name' => $project->name, 'number' => $project->number]);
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
