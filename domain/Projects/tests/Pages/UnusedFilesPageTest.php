<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Pages;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dto\VolumeInspection;
use App\Engine\Options\None;
use App\Engine\Projects\Commands\ReserveScratchVolume\ReserveScratchVolumeCommand;
use App\Engine\Projects\Models\ScratchVolume;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\DialogReferenceData;
use App\Http\Dialogs\AgentFilesDialog;
use Domain\Projects\Commands\CleanProjectLeftover\CleanProjectLeftoverCommand;
use Domain\Projects\Commands\DeleteProject\DeleteProjectCommand;
use Domain\Projects\Commands\DeleteUnusedVolumes\DeleteUnusedVolumesCommand;
use Domain\Projects\Commands\RecordUnusedVolumes\RecordUnusedVolumesCommand;
use Domain\Projects\Commands\StartInstallationInspection\StartInstallationInspectionCommand;
use Domain\Projects\Data\DeleteProjectData;
use Domain\Projects\Data\RecordUnusedVolumesData;
use Domain\Projects\Data\UnusedVolumeData;
use Domain\Projects\Enums\VolumeContent;
use Domain\Projects\Enums\VolumeFault;
use Domain\Projects\Http\Pages\UnusedFilesPage;
use Domain\Projects\Jobs\RemoveProjectLeftover;
use Domain\Projects\Models\ProjectStorage;
use Domain\Projects\Tests\Support\SeedsEarlierInstalls;
use Domain\Projects\Tests\Support\SeedsStorage;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia;
use Tests\Drivers\SeenDocker;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(UnusedFilesPage::class)]
final class UnusedFilesPageTest extends EngineTestCase
{
    use SeedsEarlierInstalls;
    use SeedsStorage;

    public function test_a_volume_that_needs_a_look_shows_with_its_reason_and_no_delete(): void
    {
        $this->actor();

        $data = RecordUnusedVolumesData::new([
            [
                'name' => 'journal-left',
                'fault' => VolumeFault::NotRecorded,
                'madeAt' => '2026-12-09T09:24:16Z',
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
            ->where('breadcrumbs.0.label', __('projects.title'))
            ->where('breadcrumbs.0.href', route('projects.index'))
            ->where('results.items.0.label', 'journal-left')
            ->where('results.items.0.line', $line)
            ->where('results.items.0.actions', [])
            ->where('landingCards.0.action.href', $address)
            ->where('pendingAction.label', __('projects.pages.unused_files.delete_all'))
            ->where('pendingAction.href', $deleteAddress));
    }

    public function test_a_deleted_project_still_being_cleaned_up_is_named_until_it_is_clean(): void
    {
        $this->actor();

        $project = $this->readyProject();

        Bus::fake([RemoveProjectLeftover::class]);

        $deleted = $this->dispatch(new DeleteProjectCommand($project->id, DeleteProjectData::new()));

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

    public function test_all_an_earlier_install_left_is_one_row_with_its_folders(): void
    {
        $this->actor();

        $this->agentsDocker()->volumeSizes = [
            'journal-a1' => 300 * 1024 ** 2,
            'journal-a2' => 110 * 1024 ** 2,
        ];

        $this->recordLeft(
            self::leftBy('first', 'journal-a1', 17, 'repository'),
            self::leftBy('first', 'journal-a2', 20),
            self::leftBy('second', 'journal-b1', 12),
            new VolumeInspection('docker-1', '2026-12-28T09:24:16Z'),
        );

        $folders = trans_choice('projects.earlier_install.folders', 2);
        $size = __('core.size_words.megabytes', ['amount' => 410]);

        $this->get(route('projects.unused-files'))->assertInertia(static fn (AssertableInertia $page) => $page
            ->where('results.total', 4)
            ->has('results.items', 3)
            ->where('results.items.0.key', 'first')
            ->where('results.items.0.label', __('projects.earlier_install.label', ['days' => '17 to 20 Dec']))
            ->where('results.items.0.line', "{$folders} · {$size}")
            ->where('results.items.0.deletion.confirm', __('projects.earlier_install.delete_question', [
                'what' => "{$folders}, {$size}",
            ]))
            ->where('results.items.0.parts.0.rawName', 'journal-a2')
            ->where('results.items.0.parts.0.name', VolumeContent::AgentFiles->label())
            ->where('results.items.0.parts.1.name', VolumeContent::ProjectFolder->label())
            ->where('results.items.0.parts.1.size', __('core.size_words.megabytes', ['amount' => 300]))
            ->where('results.items.1.key', 'second')
            ->where('results.items.1.line', trans_choice('projects.earlier_install.folders', 1))
            ->where('results.items.1.parts.0.size', null)
            ->where('results.items.1.parts.0.deletion.confirm', __('projects.earlier_install.delete_part'))
            ->where('results.items.2.label', __('projects.earlier_install.unknown_label', ['days' => '28 Dec'])));
    }

    public function test_the_files_of_this_journal_stand_above_what_earlier_installs_left(): void
    {
        $this->actor();

        $this->agentsDocker();

        $this->dispatch(new RecordUnusedVolumesCommand(RecordUnusedVolumesData::new([
            UnusedVolumeData::of(self::leftBy('first', 'journal-a1', 20), VolumeFault::OtherJournal, new None()),
            UnusedVolumeData::of($this->volumeOfInstallation('journal-x'), VolumeFault::LeftAfterWork, new None()),
            UnusedVolumeData::of($this->volumeOfInstallation('journal-y'), VolumeFault::NotRecorded, new None()),
        ])));

        $this->get(route('projects.unused-files'))->assertInertia(static fn (AssertableInertia $page) => $page
            ->where('results.items.0.rawName', 'journal-y')
            ->where('results.items.1.rawName', 'journal-x')
            ->where('results.items.2.key', 'first'));
    }

    public function test_each_group_shows_only_the_volumes_of_that_group(): void
    {
        $this->actor();

        $data = RecordUnusedVolumesData::new([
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
        ]);

        $this->dispatch(new RecordUnusedVolumesCommand($data));

        foreach ([
            'lost' => 'journal-copy',
            'remakeable' => 'journal-probe',
            'unrecognised' => 'journal-other',
        ] as $group => $name) {
            $this->get(
                route('projects.unused-files', ['filter' => $group]),
            )->assertInertia(static fn (AssertableInertia $page) => $page
                ->has('results.items', 1)
                ->where('results.items.0.label', $name));
        }
    }

    public function test_volumes_made_for_a_project_are_named_after_it_with_one_read_of_its_files(): void
    {
        $this->actor();

        $this->agentsDocker();

        $project = $this->projectWithRemote();

        $volumes = [$this->volumeStorage($project), $this->volumeStorage($project)];

        $data = RecordUnusedVolumesData::new(array_map(self::leftVolumeOf(...), $volumes));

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

    #[WritesRecords('files that Docker no longer holds')]
    public function test_the_files_of_a_deleted_agent_show_what_is_in_them_before_their_delete_and_go_with_it(): void
    {
        $docker = new SeenDocker();

        $this->app->instance(DockerService::class, $docker);

        $docker->output = "file\nsome-digest\n2048 notes.txt\n";

        $actor = $this->actor();
        $scratch = $this->dispatch(new ReserveScratchVolumeCommand($actor->actorId()));

        $data = RecordUnusedVolumesData::new([
            [
                'name' => 'journal-files',
                'fault' => VolumeFault::AgentDeleted,
                'madeAt' => '2026-12-09T09:24:16Z',
                'scratchVolumeId' => $scratch->id,
                'agentName' => 'Ada',
            ],
        ]);

        $this->dispatch(new RecordUnusedVolumesCommand($data));

        $dialog = DialogReferenceData::forRecord(AgentFilesDialog::class, $scratch->id);

        $address = route('projects.unused-files', ['filter' => 'lost']);

        $this->get($address)->assertInertia(static fn (AssertableInertia $page) => $page
            ->where('results.items.0.label', __('projects.unknown_volume.agent_label', ['name' => 'Ada']))
            ->where('results.items.0.actions.0.dialog.key', $dialog->key)
            ->where('pendingAction', null));

        $this->assertDialog(route('projects.unused-files'), $dialog, fn (AssertableInertia $dialog) => $dialog
            ->where('dialog.recordId', $scratch->id));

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
