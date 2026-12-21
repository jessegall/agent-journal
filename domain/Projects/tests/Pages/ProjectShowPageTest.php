<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Pages;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Docker\Dto\ContainerStart;
use App\Enums\Icon;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\DialogReferenceData;
use Domain\Projects\Commands\AddProjectFolderAgent\AddProjectFolderAgentCommand;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Commands\CreateProjectBackup\CreateProjectBackupCommand;
use Domain\Projects\Commands\CreateProjectCheckout\CreateProjectCheckoutCommand;
use Domain\Projects\Commands\CreateProjectLink\CreateProjectLinkCommand;
use Domain\Projects\Commands\CreateStorageLock\CreateStorageLockCommand;
use Domain\Projects\Commands\DeleteProject\DeleteProjectCommand;
use Domain\Projects\Commands\DeleteProjectStorage\DeleteProjectStorageCommand;
use Domain\Projects\Commands\RequestFolderAccess\RequestFolderAccessCommand;
use Domain\Projects\Commands\RestoreProjectBackup\RestoreProjectBackupCommand;
use Domain\Projects\Commands\RestoreProjectLeftover\RestoreProjectLeftoverCommand;
use Domain\Projects\Commands\SwitchProjectStorage\SwitchProjectStorageCommand;
use Domain\Projects\Commands\UpdateStorageOperation\UpdateStorageOperationCommand;
use Domain\Projects\Data\CreateProjectCheckoutData;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Data\CreateStorageLockData;
use Domain\Projects\Data\DeleteProjectData;
use Domain\Projects\Data\PreparedCheckoutData;
use Domain\Projects\Data\ProjectReaderData;
use Domain\Projects\Data\RequestFolderAccessData;
use Domain\Projects\Data\StorageContentsData;
use Domain\Projects\Data\StorageOperationStateData;
use Domain\Projects\Data\StorageStepResultData;
use Domain\Projects\Data\UpdateStorageOperationData;
use Domain\Projects\Enums\BackupDisk;
use Domain\Projects\Enums\FolderMode;
use Domain\Projects\Enums\StorageOperationStatus;
use Domain\Projects\Enums\StorageOperationType;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Http\Dialogs\CheckoutChangesDialog;
use Domain\Projects\Http\Dialogs\DeleteProjectDialog;
use Domain\Projects\Http\Dialogs\DeleteStorageDialog;
use Domain\Projects\Http\Dialogs\GetFilesDialog;
use Domain\Projects\Http\Dialogs\ProjectDockerDialog;
use Domain\Projects\Http\Dialogs\SendFilesDialog;
use Domain\Projects\Http\Pages\ProjectShowPage;
use Domain\Projects\Http\Support\ProjectDeletionReader;
use Domain\Projects\Jobs\BackUpProjectStorage;
use Domain\Projects\Jobs\InspectFolder;
use Domain\Projects\Jobs\RemoveProjectLeftover;
use Domain\Projects\Jobs\RestoreBackupIntoVolume;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectCheckout;
use Domain\Projects\Resources\ProjectResource;
use Domain\Projects\Tests\Support\AllowsFolderAgents;
use Domain\Projects\Tests\Support\EndsStorageWork;
use Domain\Projects\Tests\Support\SeedsDockerWriters;
use Domain\Projects\Tests\Support\SeedsTransfers;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;
use Tests\Drivers\SeenDocker;
use Tests\Support\Attributes\PageTest;
use Tests\Support\EngineTestCase;

#[PageTest(ProjectShowPage::class)]
final class ProjectShowPageTest extends EngineTestCase
{
    use AllowsFolderAgents;
    use EndsStorageWork;
    use SeedsDockerWriters;
    use SeedsTransfers;

    public function test_the_project_shows_beside_the_list(): void
    {
        $project = $this->project();

        $this->get("/projects/{$project->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->component('list/Index')
            ->where('selectedKey', $project->id)
            ->where('frame.slotComponent.path', 'components/reader/ProjectReader')
            ->where('reader.meta', "Project {$project->number}")
            ->where('reader.title', 'Agent journal')
            ->where('reader.sections.0.lines.0.text', '/Users/someone/projects/agent-journal')
            ->where('reader.icon', Icon::Project->value)
            ->where('reader.sections.0.title', __('projects.reader.files'))
            ->where('reader.sections.0.count', 1)
            ->where(
                'reader.sections.0.lines.0.line',
                fn (string $line): bool => str_starts_with($line, __('projects.reader.on_server')),
            )
            ->where('reader.menu.groups.1.items.0.label', __('projects.actions.check_files'))
            ->where('reader.menu.groups.1.items.1.label', __('projects.actions.unlink', ['folder' => 'agent-journal']))
            ->where('reader.menu.groups.0.items.0.label', __('projects.actions.start_chat'))
            ->where(
                'reader.menu.groups.1.items',
                fn (Collection $actions): bool => $actions->doesntContain(
                    'action.page.dialog.key',
                    DialogReferenceData::to(RequestFolderAccessCommand::class)->key,
                ),
            )
            ->where('reader.menu.groups.4.items.0.label', 'Delete'));
    }

    public function test_a_project_without_files_says_how_to_give_it_some(): void
    {
        $this->actor();

        $empty = $this->dispatch(new CreateProjectCommand(CreateProjectData::new(name: 'Empty')));

        $line = __('projects.reader.no_files', [
            'create' => __('projects.actions.make_place'),
            'connect' => __('projects.actions.connect'),
        ]);

        $this->get("/projects/{$empty->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('reader.body', $line)
            ->where('reader.sections', [])
            ->where(
                'reader.menu.groups.0.items',
                fn (Collection $leading): bool => $leading->doesntContain('label', __('projects.actions.connect')),
            )
            ->where(
                'reader.menu.groups',
                fn (Collection $groups): bool => $groups->flatten()->containsStrict(
                    DialogReferenceData::to(RequestFolderAccessCommand::class)->key,
                ),
            )
            ->where(
                'reader.menu.groups.1.items',
                fn (Collection $actions): bool => $actions->contains(
                    'action.page.href',
                    route('projects.link', $empty->id),
                ),
            ));
    }

    public function test_a_folder_waiting_for_access_shows_the_line_to_run_and_cancel(): void
    {
        $project = $this->project();
        $folder = sys_get_temp_dir().'/exports-'.Str::random(8);

        config(['projects.folder_access.requests' => $folder]);

        $this->post(
            ReaderActionAddress::of(RequestFolderAccessCommand::class, $project->id),
            ['folder' => '/srv/work/atlas'],
        );

        $this->get("/projects/{$project->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where(
                'reader.fields',
                fn (Collection $fields): bool => $fields->contains('label', __('projects.reader.run_on_server')),
            )
            ->where(
                'reader.menu.groups.1.items',
                fn (Collection $actions): bool => $actions->contains('label', __('projects.actions.cancel_access')),
            ));
    }

    public function test_the_folder_field_reads_folders_only_when_its_picker_opens(): void
    {
        $this->actor();

        $project = $this->dispatch(new CreateProjectCommand(CreateProjectData::new(name: 'Empty')));

        $this->get("/projects/{$project->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('reader.menu.forms.0.fields.0.type', 'component')
            ->where('reader.menu.forms.0.fields.0.component.path', 'components/form/FolderField')
            ->missing('folderListing')
            ->reloadOnly('folderListing', fn (AssertableInertia $reload) => $reload->has('folderListing.path')));
    }

    public function test_an_unknown_project_is_not_found(): void
    {
        $this->actor();
        $this->withExceptionHandling();

        $this->get('/projects/01JABCDEFGHJKMNPQRSTVWXYZ0')->assertNotFound();
    }

    public function test_a_project_waiting_for_its_folder_says_so(): void
    {
        $project = $this->project();

        $this->post("/projects/{$project->id}/link");

        $this->get("/projects/{$project->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->missing('reader.state'));
    }

    public function test_the_files_show_the_last_backup_with_restore_and_the_project_offers_back_up(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $backup = $this->writtenBackup($project, $this->fakeSecrets());
        $note = __('projects.reader.backup_not_tested').' '.BackupDisk::Other->label();

        $this->get("/projects/{$project->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('reader.sections.1.title', __('projects.reader.backups'))
            ->has('reader.facts', 1)
            ->where('reader.sections.1.lines', fn (
                Collection $lines,
            ): bool => $lines->contains(static fn (array $line): bool => $line['line'] === $note
                && $line['action']['label'] === __('projects.actions.restore')
                && $line['action']['confirm'] === __('projects.actions.restore_question')
                && str_contains($line['action']['href'], $backup->id)))
            ->where(
                'reader.menu.groups',
                fn (Collection $groups): bool => $groups->flatten()->containsStrict(__('projects.actions.back_up')),
            ));
    }

    public function test_a_project_whose_files_are_a_volume_offers_back_up(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $backup = $this->writtenBackup($project, $this->fakeSecrets());

        Bus::fake([RemoveProjectLeftover::class]);

        $leftover = $this->dispatch(new DeleteProjectCommand($project->id, DeleteProjectData::new()));
        $restored = $this->dispatch(new RestoreProjectLeftoverCommand($leftover->id));
        $operation = Project::query()->findOrFail($restored->id)->allOperations()->sole();
        $docker = $this->agentsDocker();

        $docker->output = 'restore unpacked';

        new RestoreBackupIntoVolume($restored->id, $operation->id)->handle($this->app->make(CommandBus::class));

        $this->recordReady(Project::query()->findOrFail($restored->id)->getStorage($operation->storage_id));

        $this->assertNotSame($project->id, $restored->id);
        $this->assertSame($backup->project_id, $project->id);

        $this->get("/projects/{$restored->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where(
                'reader.menu.groups',
                fn (Collection $groups): bool => $groups->flatten()->containsStrict(__('projects.actions.back_up')),
            ));
    }

    public function test_a_copy_offers_delete_whose_dialog_reads_what_would_be_lost_with_that_copy_only_when_it_opens(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $docker = $this->agentsDocker();
        $copy = $this->readyCopy($project, $docker);
        $digest = StorageContentsData::fromPrinted("new 12 notes.txt\nfingerprint of-the-notes")->fingerprint;

        $docker->output = "new 12 notes.txt\nfingerprint of-the-notes";

        $this->get("/projects/{$project->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('reader.sections.0.lines', fn (
                Collection $lines,
            ): bool => $lines->contains(static fn (array $line): bool => $line['text'] === $copy->label()
                && $line['action']['dialog']['key'] === DialogReferenceData::to(DeleteStorageDialog::class)->key)));

        $reference = DialogReferenceData::forRecord(
            DeleteStorageDialog::class,
            $copy->id,
        );

        $this->assertDialog("/projects/{$project->id}", $reference, fn (AssertableInertia $dialog) => $dialog
            ->where('dialog.recordId', $copy->id)
            ->where('dialog.sections.0.lines.0.text', 'notes.txt')
            ->where('dialog.deleteAction.href', fn (string $href): bool => str_contains($href, $digest)));

        $this->assertDialog("/projects/{$project->id}", DialogReferenceData::forRecord(
            DeleteProjectDialog::class,
            $project->id,
        ), fn (AssertableInertia $dialog) => $dialog
            ->where('dialog.recordId', $project->id)
            ->where('dialog.title', __('projects.actions.delete_question')));
    }

    public function test_the_docker_dialog_reads_each_folders_docker_and_the_disk_only_when_it_opens_and_turns_it_off(): void
    {
        $this->actor();

        config(['projects.docker_root' => storage_path('framework/testing/project-docker')]);

        $agent = $this->dockerWriter();
        $checkout = $this->checkoutOf($agent);
        $project = Project::query()->findOrFail($checkout->project_id);
        $docker = $this->startAgent($agent);
        $storage = $project->getStorage($checkout->storage_id);

        $docker->output = "Filesystem 1024-blocks Used Available Capacity Mounted on\n/dev/vda1 209715200 165675008 44040192 79% /files\n";

        $reference = DialogReferenceData::forRecord(
            ProjectDockerDialog::class,
            $project->id,
        );

        $this->assertDialog("/projects/{$project->id}", $reference, fn (AssertableInertia $dialog) => $dialog
            ->where('dialog.note', __('projects.docker.note'))
            ->where('dialog.disk', str_contains(?, '42'))
            ->where('dialog.folders.0.heading', $storage->label())
            ->where('dialog.folders.0.state', __('projects.docker.running'))
            ->where('dialog.switchAction.label', __('projects.actions.turn_off_docker'))
            ->where('dialog.switchAction.href', str_contains(?, 'disable')));

        $this->assertDialog("/projects/{$project->id}", DialogReferenceData::forRecord(
            DeleteProjectDialog::class,
            $project->id,
        ), fn (AssertableInertia $dialog) => $dialog
            ->where(
                'dialog.sections',
                fn (Collection $sections): bool => $sections->contains('title', __('projects.docker.title')),
            ));
    }

    public function test_deleting_a_copy_stays_on_the_project_and_deleting_the_project_goes_to_the_list(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $docker = $this->agentsDocker();
        $copy = $this->readyCopy($project, $docker);
        $digest = StorageContentsData::fromPrinted("new 12 notes.txt\nfingerprint of-the-notes")->fingerprint;

        $docker->output = "new 12 notes.txt\nfingerprint of-the-notes";

        $ofCopy = ReaderActionAddress::of(DeleteProjectStorageCommand::class, $project->id, [
            'storage' => $copy->id,
            'agreedDigest' => $digest,
        ]);

        $this->from("/projects/{$project->id}")->post($ofCopy)->assertRedirect("/projects/{$project->id}");

        $empty = $this->dispatch(new CreateProjectCommand(CreateProjectData::new(name: 'Empty')));

        $agreed = StorageContentsData::combined([])->fingerprint;
        $ofProject = ReaderActionAddress::of(DeleteProjectCommand::class, $empty->id, ['agreedDigest' => $agreed]);

        $this->from("/projects/{$empty->id}")->post($ofProject)->assertRedirect('/projects');
    }

    public function test_a_linked_project_shows_the_line_that_opens_the_journal_in_its_folder_to_copy(): void
    {
        $this->actor();

        $project = $this->readyProject();

        $this->linkProject($project);

        $openField = [
            'label' => __('projects.reader_open_line'),
            'value' => ProjectReaderData::OPEN_LINE,
            'isCopyable' => true,
            'isTime' => false,
        ];

        $this->get("/projects/{$project->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('reader.fields', fn (Collection $fields): bool => $fields->contains($openField)));
    }

    public function test_a_linked_project_offers_sending_and_getting_files_whose_dialog_reads_the_newest_transfer(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $machineList = "head\tnone\nfile\ttracked\t100644\taaaa\t4\tREADME";

        $this->linkProject($project);

        $this->previewedTransferOf($project, $machineList, $machineList);

        $reference = DialogReferenceData::forRecord(
            SendFilesDialog::class,
            $project->id,
        );

        $this->assertDialog("/projects/{$project->id}", $reference, fn (AssertableInertia $dialog) => $dialog
            ->where('dialog.direction', 'send')
            ->where('dialog.choices.0.path', 'README')
            ->where('dialog.choices.0.isChosen', true)
            ->where('dialog.command', str_starts_with(?, 'journal tools send ')));

        $this->assertDialog("/projects/{$project->id}", DialogReferenceData::forRecord(
            GetFilesDialog::class,
            $project->id,
        ), fn (AssertableInertia $dialog) => $dialog
            ->where('dialog.command', 'journal tools preview get'));
    }

    public function test_the_project_offers_move_until_its_files_are_in_a_volume_and_using_restored_files(): void
    {
        $this->freezeTime();

        $this->actor();

        $project = $this->readyProject();
        $backup = $this->writtenBackup($project, $this->fakeSecrets());
        $docker = $this->agentsDocker();
        $operation = $this->dispatch(new RestoreProjectBackupCommand($project->id, $backup->id));
        $job = new RestoreBackupIntoVolume($project->id, $operation->id);

        $docker->output = 'restore unpacked';

        $job->handle($this->app->make(CommandBus::class));

        $stored = Project::query()->findOrFail($project->id);
        $restored = $stored->getStorage($stored->getOperation($operation->id)->storage_id);
        $useLabel = __('projects.actions.use_files', ['files' => $restored->label()]);

        $this->get("/projects/{$project->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('reader.menu.groups', fn (Collection $groups): bool => $groups->flatten()->containsStrict(
                __('projects.actions.move'),
            )
                && $groups->flatten()->containsStrict($useLabel)));

        $this->recordReady($restored);

        $this->dispatch(new SwitchProjectStorageCommand($project->id, $restored->id));

        $this->get("/projects/{$project->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('reader.menu.groups', fn (Collection $groups): bool => $groups->flatten()->doesntContainStrict(
                __('projects.actions.move'),
            )
                && $groups->flatten()->containsStrict(__('projects.actions.back_up'))));
    }

    public function test_a_folder_connected_beside_files_in_use_is_used_once_it_is_chosen(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $used = Project::query()->findOrFail($project->id)->getFolderStorage();

        $this->dispatch(
            new RequestFolderAccessCommand(
                $project->id,
                RequestFolderAccessData::new('/projects/borealis'),
            ),
        );

        $folder = Project::query()
            ->findOrFail($project->id)
            ->allStorages()
            ->firstWhere('location', '/projects/borealis');

        $this->recordReady($folder);

        $inUse = __('projects.reader.in_use');
        $useLabel = __('projects.actions.use_files', ['files' => 'borealis']);

        $this->get("/projects/{$project->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where(
                'reader.menu.groups',
                fn (Collection $groups): bool => $groups->flatten()->containsStrict($useLabel),
            )
            ->where('reader.sections.0.lines', fn (
                Collection $lines,
            ): bool => $lines->contains(static fn (array $line): bool => $line['text'] === $used->location
                && str_contains($line['line'], $inUse))));

        $this->dispatch(new SwitchProjectStorageCommand($project->id, $folder->id));

        $this->assertSame($folder->id, Project::query()->findOrFail($project->id)->checkoutSource()->id);

        $usePrevious = __('projects.actions.use_files', ['files' => basename($used->location)]);

        $this->get("/projects/{$project->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where(
                'reader.menu.groups',
                fn (Collection $groups): bool => $groups->flatten()->containsStrict($usePrevious),
            ));
    }

    public function test_a_link_whose_code_ran_out_or_whose_project_has_its_files_shows_no_state(): void
    {
        $this->actor();

        $empty = $this->dispatch(new CreateProjectCommand(CreateProjectData::new(name: 'Empty')));

        $this->dispatch(new CreateProjectLinkCommand($empty->id));

        $this->get("/projects/{$empty->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->missing('reader.state'));

        $this->travel(2)->days();

        $this->get("/projects/{$empty->id}")->assertInertia(
            fn (AssertableInertia $page) => $page->missing('reader.state'),
        );

        $ready = $this->readyProject();

        $this->dispatch(new CreateProjectLinkCommand($ready->id));

        $this->get("/projects/{$ready->id}")->assertInertia(
            fn (AssertableInertia $page) => $page->missing('reader.state'),
        );
    }

    public function test_the_reader_of_a_project_asks_the_database_nothing_twice(): void
    {
        $this->actor();

        $project = $this->readyProject();

        $this->dispatch(new CreateProjectLinkCommand($project->id));

        DB::enableQueryLog();

        Project::query()->findOrFail($project->id)->toRecordReader();

        $queries = array_map(
            static fn (array $query): string => $query['query'].json_encode($query['bindings']),
            DB::getQueryLog(),
        );

        $this->assertSame([], array_diff_key($queries, array_unique($queries)));
    }

    public function test_a_backup_being_made_shows_how_far_it_came(): void
    {
        $this->actor();

        $project = $this->readyProject();

        Bus::fake([BackUpProjectStorage::class]);

        $this->dispatch(new CreateProjectBackupCommand($project->id));

        $this->get("/projects/{$project->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('reader.sections.1.lines', fn (
                Collection $lines,
            ): bool => $lines->contains(static fn (
                array $line,
            ): bool => $line['text'] === __('projects.reader.backup_running')
                && $line['line'] === __('projects.reader.backup_writing'))));
    }

    public function test_an_agent_on_the_user_machine_is_listed_and_named_before_the_project_is_deleted(): void
    {
        $project = $this->projectWithFolderAgents($this->actor());
        $agent = $this->newActor();

        $this->asActor($agent, fn () => $this->dispatch(new AddProjectFolderAgentCommand($project->id)));

        $section = __('projects.agents_reader_extension.section');
        $name = $agent->name();

        $isListed = static fn (array $found): bool => $found['title'] === $section && $found['lines'][0]['text'] === $name;

        $this->get("/projects/{$project->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('reader.factSections', fn (Collection $sections): bool => $sections->contains($isListed)));

        $deletion = $this->app->make(ProjectDeletionReader::class)->deletionOf($project->fresh());

        $this->assertStringContainsString($name, $deletion->toJson());
    }

    public function test_work_on_the_files_that_failed_shows_with_its_reason_until_newer_work_starts(): void
    {
        $this->actor();

        $project = $this->readyProject();

        Bus::fake([BackUpProjectStorage::class]);

        $this->dispatch(new CreateProjectBackupCommand($project->id));

        $operation = Project::query()->findOrFail($project->id)->getRunningBackup();
        $reason = ProjectRefused::backupLfs('video.mp4')->getMessage();

        $state = StorageOperationStateData::from([
            'status' => StorageOperationStatus::Failed,
            'progress' => 1,
            'outcome' => $reason,
        ]);

        $data = UpdateStorageOperationData::new($state, StorageStepResultData::nothing());

        $this->dispatch(new UpdateStorageOperationCommand($project->id, $operation->id, $data));

        $noBackup = trans_choice('projects.project_delete_dialog.backups', 0);

        $isFailure = static fn (array $line): bool => $line['text'] === StorageOperationType::Backup->failedLabel()
            && $line['line'] === $reason;

        $this->get("/projects/{$project->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('reader.sections.1.lines', fn (Collection $lines): bool => $lines->contains($isFailure)));

        $reference = DialogReferenceData::forRecord(
            DeleteProjectDialog::class,
            $project->id,
        );

        $this->assertDialog("/projects/{$project->id}", $reference, fn (AssertableInertia $dialog) => $dialog
            ->where(
                'dialog.sections',
                fn (Collection $sections): bool => $sections->flatten()->containsStrict($noBackup),
            ));

        $this->dispatch(new CreateProjectBackupCommand($project->id));

        $this->get("/projects/{$project->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('reader.sections.1.lines', fn (Collection $lines): bool => $lines->doesntContain($isFailure)));
    }

    public function test_the_agents_working_here_show_their_folder_and_whether_they_write_and_review_reads_the_changes_of_one(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $writer = $this->newActor();
        $reader = $this->newActor();

        $writer->name = 'Ada';

        $reader->name = 'Grace';

        $writer->save();
        $reader->save();

        $checkoutData = CreateProjectCheckoutData::fromFolderMode(FolderMode::ProjectFolder);

        $checkout = $this->asActor(
            $writer,
            fn () => $this->dispatch(new CreateProjectCheckoutCommand($project->id, $checkoutData)),
        );

        $readerCheckout = $this->asActor(
            $reader,
            fn () => $this->dispatch(new CreateProjectCheckoutCommand($project->id, $checkoutData)),
        );

        $stored = ProjectCheckout::query()->findOrFail($checkout->id);
        $readerStored = ProjectCheckout::query()->findOrFail($readerCheckout->id);

        $confirmData = PreparedCheckoutData::from([
            'commit' => str_repeat('a', 40),
            'branch' => 'main',
        ]);

        $lockData = CreateStorageLockData::new('Ada');

        $this->confirmCheckout($stored, $confirmData);
        $this->confirmCheckout($readerStored, $confirmData);

        $this->dispatch(new CreateStorageLockCommand($project->id, $stored->storage_id, $writer->actorId(), $lockData));

        $docker = $this->agentsDocker();

        $docker->output = "changed src/A.php\nchanged README.md\n";

        $folder = FolderMode::ProjectFolder->label();

        $writerLine = __('projects.agents_reader_extension.line', [
            'place' => "{$folder} main",
            'state' => __('projects.agents_reader_extension.writing'),
        ]);

        $isWriterLine = static fn (array $line): bool => $line['text'] === 'Ada'
            && $line['line'] === $writerLine
            && $line['action']['dialog']['key'] === DialogReferenceData::to(CheckoutChangesDialog::class)->key;

        $isAgentSection = static fn (
            array $section,
        ): bool => $section['title'] === __('projects.agents_reader_extension.section')
            && collect($section['lines'])->contains($isWriterLine);

        $this->get("/projects/{$project->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('reader.factSections', fn (Collection $sections): bool => $sections->contains($isAgentSection)));

        $reference = DialogReferenceData::forRecord(
            CheckoutChangesDialog::class,
            $stored->id,
        );

        $this->assertDialog("/projects/{$project->id}", $reference, fn (AssertableInertia $dialog) => $dialog
            ->where('dialog.checkoutId', $stored->id)
            ->where('dialog.files', ['src/A.php', 'README.md']));

        $this->assertSame(1, self::statusReadsOf($docker));
    }

    public function test_the_checkout_script_lists_the_changed_and_new_files_of_a_folder(): void
    {
        $folder = sys_get_temp_dir().'/status-'.Str::random(8);

        File::ensureDirectoryExists($folder);

        Process::path($folder)
            ->run('git init -q && git -c user.name=t -c user.email=t@t commit -q --allow-empty -m start')
            ->throw();

        File::put("{$folder}/new.txt", 'a');

        $script = base_path('domain/Projects/resources/checkout/prepare.sh');

        $result = Process::env([
            'MODE' => 'status',
            'SOURCE' => $folder,
            'AGENT_OWNER' => '0:0',
        ])->run(['sh', $script])->throw();

        $this->assertSame(['changed', 'new.txt'], explode(' ', trim($result->output())));
    }

    /**
     * How many times Git read the changed files of a folder.
     */
    private static function statusReadsOf(SeenDocker $docker): int
    {
        return count(array_filter($docker->startedContainers, self::isStatusRead(...)));
    }

    /**
     * Whether the container ran Git to read the changed files of a folder.
     */
    private static function isStatusRead(ContainerStart $start): bool
    {
        return $start->environment->valueOf('MODE')->getOrElse(null) === 'status';
    }

    /**
     * A project in a folder on the user's machine, created by a signed-in user.
     */
    private function project(): ProjectResource
    {
        config(['projects.host_folder' => '/Users/someone/projects']);

        Bus::fake([InspectFolder::class]);

        $this->actor();

        return $this->dispatch(
            new CreateProjectCommand(
                CreateProjectData::new(name: 'Agent journal', folder: '/Users/someone/projects/agent-journal'),
            ),
        );
    }
}
