<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Jobs;

use App\Engine\Docker\Dto\VolumeInspection;
use App\Engine\Drivers\CleanUp\Events\AgentCopyMeasured;
use Domain\Projects\Commands\CreateStorageLock\CreateStorageLockCommand;
use Domain\Projects\Commands\DeleteProjectStorage\DeleteProjectStorageCommand;
use Domain\Projects\Data\CreateStorageLockData;
use Domain\Projects\Data\DeleteProjectStorageData;
use Domain\Projects\Data\StorageContentsData;
use Domain\Projects\Data\StorageEntryData;
use Domain\Projects\Enums\FolderMode;
use Domain\Projects\Enums\ProjectStorageStatus;
use Domain\Projects\Enums\StorageEntryType;
use Domain\Projects\Enums\StorageOperationStatus;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Exceptions\StorageWorkWaiting;
use Domain\Projects\Jobs\DeleteProjectVolume;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectStorage;
use Domain\Projects\Resources\StorageOperationResource;
use Domain\Projects\Support\FolderSourceResolver;
use Domain\Projects\Support\WorktreeLayout;
use Domain\Projects\Tests\Support\SeedsStorage;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Drivers\SeenDocker;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DeleteProjectVolume::class)]
final class DeleteProjectVolumeTest extends EngineTestCase
{
    use SeedsStorage;

    private const string SPACED_NAME = 'my notes.txt';

    private const string CONTENTS = "new 12 notes.txt\nfingerprint of-the-notes";

    public function test_the_volume_and_its_storage_go_once_the_contents_are_the_agreed_ones(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $docker = $this->agentsDocker();
        $copy = $this->readyCopy($project, $docker);
        $operation = $this->agreedDelete($project, $copy, $docker);

        $this->runJob($project, $operation);

        $this->assertSame([$copy->location], $docker->removedVolumes);
        $this->assertFalse(Project::query()->findOrFail($project->id)->hasStorage($copy->id));
    }

    public function test_the_agent_of_a_deleted_worktree_no_longer_takes_its_room(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $docker = $this->agentsDocker();
        $worktree = $this->readyCopy($project, $docker, FolderMode::Worktree);
        $operation = $this->agreedDelete($project, $worktree, $docker);

        $this->recordEvents();

        $this->runJob($project, $operation);

        $this->assertRaised(
            AgentCopyMeasured::class,
            static fn (AgentCopyMeasured $event): bool => $event->bytes->isEmpty(),
        );
    }

    public function test_one_container_compares_a_worktree_and_takes_it_out_of_its_repository_before_it_goes(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $docker = $this->agentsDocker();
        $worktree = $this->readyCopy($project, $docker, FolderMode::Worktree);
        $operation = $this->agreedDelete($project, $worktree, $docker);
        $started = count($docker->startedContainers);
        $folder = $this->app->make(FolderSourceResolver::class)->gitFolderOf($worktree->asResource());

        $this->runJob($project, $operation);

        $removals = array_slice($docker->startedContainers, $started);
        $removed = $removals[0];

        $this->assertCount(1, $removals);
        $this->assertSame('unregister', $removed->environment->valueOf('MODE')->get());

        $this->assertSame(
            StorageContentsData::fromPrinted(self::CONTENTS)->fingerprint,
            $removed->environment->valueOf('AGREED')->get(),
        );

        $this->assertEquals($folder->writable()->mounts, $removed->mounts);
        $this->assertSame(WorktreeLayout::folderOf($worktree->id), $removed->environment->valueOf('SOURCE')->get());
        $this->assertSame([$worktree->location], $docker->removedVolumes);
    }

    public function test_the_delete_waits_while_an_agent_still_writes_and_goes_on_after_it(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $docker = $this->agentsDocker();
        $copy = $this->readyCopy($project, $docker);
        $data = CreateStorageLockData::new('Ada');
        $actorId = $this->newActor()->actorId();

        $this->dispatch(new CreateStorageLockCommand($project->id, $copy->id, $actorId, $data));

        $operation = $this->agreedDelete($project, $copy, $docker);

        $this->runJob($project, $operation);

        $waiting = Project::query()->findOrFail($project->id)->getOperation($operation->id);

        $this->assertSame(StorageWorkWaiting::forWriter('Ada')->getMessage(), $waiting->outcome->get());
        $this->assertSame([], $docker->removedVolumes);
    }

    public function test_files_changed_after_the_owner_looked_keep_the_copy_and_put_it_back_in_use(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $docker = $this->agentsDocker();
        $copy = $this->readyCopy($project, $docker);
        $operation = $this->agreedDelete($project, $copy, $docker);

        $docker->output = "new 12 notes.txt\nfingerprint of-other-notes";

        $this->runJob($project, $operation);

        $ended = Project::query()->findOrFail($project->id)->getOperation($operation->id);

        $this->assertSame(StorageOperationStatus::Failed, $ended->status);
        $this->assertSame(ProjectRefused::filesChangedSinceLooked()->getMessage(), $ended->outcome->get());
        $this->assertSame(ProjectStorageStatus::Ready, $copy->fresh()->status);
        $this->assertSame([], $docker->removedVolumes);
    }

    public function test_a_worktree_that_changed_after_the_owner_looked_stays(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $docker = $this->agentsDocker();
        $worktree = $this->readyCopy($project, $docker, FolderMode::Worktree);
        $operation = $this->agreedDelete($project, $worktree, $docker);

        $docker->exitCode = 6;

        $this->runJob($project, $operation);

        $ended = Project::query()->findOrFail($project->id)->getOperation($operation->id);

        $this->assertSame(ProjectRefused::filesChangedSinceLooked()->getMessage(), $ended->outcome->get());
        $this->assertSame([], $docker->removedVolumes);
    }

    public function test_a_new_volume_under_the_same_name_is_left_alone(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $docker = $this->agentsDocker();
        $copy = $this->readyCopy($project, $docker);
        $operation = $this->agreedDelete($project, $copy, $docker);
        $made = $docker->inspectVolume($copy->location)->get();
        $others = array_filter($docker->volumes, static fn (VolumeInspection $volume): bool => $volume !== $made);

        $docker->volumes = [...$others, new VolumeInspection($made->name, '2026-12-20T10:00:00Z', $made->labels)];

        $this->runJob($project, $operation);

        $ended = Project::query()->findOrFail($project->id)->getOperation($operation->id);

        $this->assertSame(StorageOperationStatus::Failed, $ended->status);
        $this->assertSame([], $docker->removedVolumes);
        $this->assertTrue($docker->inspectVolume($copy->location)->isDefined());
    }

    public function test_the_script_names_what_only_the_folder_holds(): void
    {
        $folder = $this->repository();

        $this->inFolder(
            $folder,
            'git checkout -q -b side && git commit -q --allow-empty -m idea && git checkout -q main',
        );

        $this->inFolder(
            $folder,
            'echo a > kept.txt && git add kept.txt && git commit -q -m kept && echo b > kept.txt && git stash -q',
        );

        $this->inFolder($folder, 'git commit -q --allow-empty -m lost && git reset -q --hard HEAD~1');

        File::put("{$folder}/.gitignore", "build/\n");
        File::ensureDirectoryExists("{$folder}/build");

        File::put("{$folder}/build/out.txt", 'abc');
        File::put($folder.'/'.self::SPACED_NAME, 'four');

        $entries = $this->contentsOf($folder)->entries;

        $facts = array_map(static fn (StorageEntryData $entry): array => [
            $entry->type,
            $entry->name,
            $entry->amount,
        ], $entries);

        $this->assertSame([StorageEntryType::New, '.gitignore', 7], $facts[0]);
        $this->assertSame([StorageEntryType::New, self::SPACED_NAME, 4], $facts[1]);
        $this->assertSame([StorageEntryType::Ignored, 'build/out.txt', 3], $facts[2]);
        $this->assertSame([StorageEntryType::BranchCommits, 'main', 2], $facts[3]);
        $this->assertSame([StorageEntryType::SideBranch, 'side', 1], $facts[4]);
        $this->assertSame(StorageEntryType::Stash, $entries[5]->type);
        $this->assertStringStartsWith('stash@{0}', $entries[5]->name);
        $this->assertSame(StorageEntryType::ReflogCommit, $entries[6]->type);
        $this->assertStringEndsWith('lost', $entries[6]->name);
    }

    public function test_a_separate_copy_names_only_the_commits_made_in_it(): void
    {
        $folder = $this->repository();
        $copy = "{$folder}-copy";

        $this->inFolder($folder, 'git commit -q --allow-empty -m second');

        $this->script([
            'MODE' => 'copy',
            'SOURCE' => $folder,
            'COPY' => $copy,
            'BRANCH' => 'work',
            'AGENT_OWNER' => (string) posix_geteuid(),
        ]);

        $this->assertSame([], $this->contentsOf($copy)->entries);

        $this->inFolder($copy, 'git commit -q --allow-empty -m made-here');

        $made = $this->contentsOf($copy)->entries;

        $this->assertCount(1, $made);

        $this->assertSame([StorageEntryType::BranchCommits, 'work', 1], [
            $made[0]->type,
            $made[0]->name,
            $made[0]->amount,
        ]);
    }

    #[DataProvider('changesAfterLooking')]
    public function test_the_fingerprint_changes_with_what_the_list_does_not_show(string $change): void
    {
        $folder = $this->repository();

        $this->inFolder(
            $folder,
            'echo one > kept.txt && git add kept.txt && git commit -q -m kept && echo two > kept.txt',
        );

        $this->inFolder(
            $folder,
            'echo abc > new.txt && echo build > .gitignore && mkdir build && echo abc > build/out.txt',
        );

        $this->inFolder(
            $folder,
            'git checkout -q -b side && git commit -q --allow-empty -m idea && git checkout -q main',
        );

        $seen = $this->contentsOf($folder);

        $this->assertSame($seen->fingerprint, $this->contentsOf($folder)->fingerprint);

        $this->inFolder($folder, $change);

        $now = $this->contentsOf($folder);

        $this->assertEquals($seen->entries, $now->entries);
        $this->assertNotSame($seen->fingerprint, $now->fingerprint);
    }

    /**
     * Changes that leave every line of the list as it was.
     *
     * @return array<string, array{string}>
     */
    public static function changesAfterLooking(): array
    {
        return [
            'a changed file edited once more' => ['echo six > kept.txt'],
            'a new file of the same length with other content' => ['echo xyz > new.txt'],
            'an ignored file of the same length with other content' => ['echo xyz > build/out.txt'],
            'a new file that became a program' => ['chmod +x new.txt'],
            'another branch with as many other commits' => [
                'git branch -f side main && git checkout -q side 2>/dev/null; git stash -q; git checkout -q side; git commit -q --allow-empty -m other; git checkout -q main; git stash pop -q; git reflog expire --expire=now --all; git gc -q --prune=now',
            ],
        ];
    }

    /**
     * A repository with one commit on main.
     */
    private function repository(): string
    {
        $folder = sys_get_temp_dir().'/contents-'.Str::random(8);

        File::ensureDirectoryExists($folder);

        $this->inFolder($folder, 'git init -q -b main && git commit -q --allow-empty -m start');

        return $folder;
    }

    /**
     * Runs the line in the folder as a Git user.
     */
    private function inFolder(string $folder, string $line): void
    {
        $names = [
            'GIT_AUTHOR_NAME' => 't',
            'GIT_AUTHOR_EMAIL' => 't@t',
            'GIT_COMMITTER_NAME' => 't',
            'GIT_COMMITTER_EMAIL' => 't@t',
        ];

        Process::path($folder)->env($names)->run($line)->throw();
    }

    /**
     * What the script says the folder holds.
     */
    private function contentsOf(string $folder): StorageContentsData
    {
        $printed = $this->script([
            'MODE' => 'contents',
            'SOURCE' => $folder,
        ]);

        return StorageContentsData::fromPrinted($printed);
    }

    /**
     * What the script prints with these values.
     *
     * @param  array<string, string>  $values
     * @return string
     */
    private function script(array $values): string
    {
        return Process::env([
            ...$values,
            'AGENT_OWNER' => '0:0',
        ])->run(['sh', base_path('domain/Projects/resources/checkout/prepare.sh')])->throw()->output();
    }

    /**
     * The delete of the copy agreed to its contents, its job held back.
     */
    private function agreedDelete(Project $project, ProjectStorage $copy, SeenDocker $docker): StorageOperationResource
    {
        $docker->output = self::CONTENTS;

        Bus::fake([DeleteProjectVolume::class]);

        $data = DeleteProjectStorageData::new(StorageContentsData::fromPrinted(self::CONTENTS)->fingerprint);

        $this->inspectFiles($project);

        return $this->dispatch(new DeleteProjectStorageCommand($project->id, $copy->id, $data));
    }

    /**
     * Runs the job of the delete's operation.
     */
    private function runJob(Project $project, StorageOperationResource $operation): void
    {
        $job = new DeleteProjectVolume($project->id, $operation->id);

        $this->app->call($job->handle(...));
    }
}
