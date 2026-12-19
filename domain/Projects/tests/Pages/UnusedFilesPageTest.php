<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Pages;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Projects\Commands\ReserveScratchVolume\ReserveScratchVolumeCommand;
use App\Engine\Projects\Models\ScratchVolume;
use App\Engine\Testing\Attributes\PageTest;
use App\Engine\Testing\EngineTestCase;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\DialogReferenceData;
use App\Http\Support\AgentFilesDialog;
use Domain\Projects\Commands\CleanProjectLeftover\CleanProjectLeftoverCommand;
use Domain\Projects\Commands\DeleteProject\DeleteProjectCommand;
use Domain\Projects\Commands\DeleteUnusedVolumes\DeleteUnusedVolumesCommand;
use Domain\Projects\Commands\RecordUnusedVolumes\RecordUnusedVolumesCommand;
use Domain\Projects\Commands\StartInstallationInspection\StartInstallationInspectionCommand;
use Domain\Projects\Data\DeleteProjectData;
use Domain\Projects\Data\RecordUnusedVolumesData;
use Domain\Projects\Enums\VolumeFault;
use Domain\Projects\Http\Pages\UnusedFilesPage;
use Domain\Projects\Jobs\RemoveProjectLeftover;
use Domain\Projects\Models\ProjectStorage;
use Domain\Projects\Tests\Support\SeedsStorage;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia;
use Tests\Drivers\SeenDocker;

#[PageTest(UnusedFilesPage::class)]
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

        $deleteAddress = ReaderActionAddress::withoutRecord(DeleteUnusedVolumesCommand::class, [
            'notice' => __('projects.pages.unused_files.deleted'),
        ]);

        $this->get(route('projects.unused-files'))->assertInertia(static fn (AssertableInertia $page) => $page
            ->component('list/Index')
            ->where('results.items.0.label', 'journal-left')
            ->where('results.items.0.line', $line)
            ->where('results.items.0.actions', [])
            ->where('frame.actions.primary.href', $address)
            ->where('pendingAction.label', __('projects.pages.unused_files.delete_all'))
            ->where('pendingAction.href', $deleteAddress));
    }

    public function test_a_deleted_project_still_being_cleaned_up_is_named_until_it_is_clean(): void
    {
        $this->actor();

        $project = $this->readyProject();

        Bus::fake([RemoveProjectLeftover::class]);

        $deleted = $this->dispatch(new DeleteProjectCommand($project->id, DeleteProjectData::from([])));

        $named = __('projects.pages.unused_files.leftover', [
            'name' => $project->name,
            'number' => $project->number,
        ]);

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

    public function test_volumes_made_for_a_project_are_named_after_it_with_one_read_of_its_files(): void
    {
        $this->actor();

        $this->agentsDocker();

        $project = $this->projectIn('');

        $volumes = [$this->volumeStorage($project), $this->volumeStorage($project)];

        $data = RecordUnusedVolumesData::from(['volumes' => array_map(self::leftVolumeOf(...), $volumes)]);

        $this->dispatch(new RecordUnusedVolumesCommand($data));

        DB::enableQueryLog();

        $label = __('projects.unknown_volume.label', [
            'project' => $project->name,
            'files' => $volumes[0]->label(),
        ]);

        $this->get(route('projects.unused-files'))->assertInertia(static fn (AssertableInertia $page) => $page
            ->where('results.items.0.label', $label)
            ->where('results.items.1.label', $label)
            ->where('results.items.0.href', route('projects.show', $project->id)));

        $reads = array_filter(
            DB::getQueryLog(),
            static fn (array $query): bool => str_contains($query['query'], 'from "project_storage"'),
        );

        $this->assertCount(1, $reads);
    }

    public function test_the_files_of_a_deleted_agent_show_what_is_in_them_before_their_delete_and_go_with_it(): void
    {
        $docker = new SeenDocker();

        $this->app->instance(DockerService::class, $docker);

        $docker->output = "file\nsome-digest\n2048 notes.txt\n";

        $actor = $this->actor();
        $scratch = $this->dispatch(new ReserveScratchVolumeCommand($actor->getKey()));

        $data = RecordUnusedVolumesData::from([
            'volumes' => [
                [
                    'name' => 'journal-files',
                    'fault' => VolumeFault::AgentDeleted,
                    'madeAt' => '2026-12-09T09:24:16Z',
                    'scratchVolumeId' => $scratch->id,
                    'agentName' => 'Ada',
                ],
            ],
        ]);

        $this->dispatch(new RecordUnusedVolumesCommand($data));

        $dialog = DialogReferenceData::to(AgentFilesDialog::class)->for($scratch->id)->key;

        $address = route('projects.unused-files', [
            'filter' => 'lost',
            'record' => $scratch->id,
        ]);

        $this->get($address)->assertInertia(static fn (AssertableInertia $page) => $page
            ->where('results.items.0.label', __('projects.unknown_volume.agent_label', ['name' => 'Ada']))
            ->where('results.items.0.actions.0.dialog.key', $dialog)
            ->where('frame.dialogs.0.dialog.key', $dialog)
            ->where('pendingAction', null)
            ->missing('deletion')
            ->reloadOnly('deletion', static fn (AssertableInertia $reload) => $reload
                ->where('deletion.recordId', $scratch->id)));

        ScratchVolume::query()->sole()->delete();

        $this->get(route('projects.unused-files'))->assertInertia(static fn (AssertableInertia $page) => $page
            ->has('results.items', 0));
    }

    /**
     * The volume of the storage as the inspection writes it down, left after work.
     *
     * @param  ProjectStorage  $storage
     * @return array<string, mixed>
     */
    private static function leftVolumeOf(ProjectStorage $storage): array
    {
        return [
            'name' => $storage->location,
            'fault' => VolumeFault::LeftAfterWork,
            'madeAt' => '2026-12-09T09:24:16Z',
            'projectId' => $storage->project_id,
        ];
    }
}
