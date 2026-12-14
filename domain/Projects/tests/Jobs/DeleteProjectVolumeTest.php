<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Jobs;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Docker\Dtos\VolumeInspection;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Commands\CreateStorageLock\CreateStorageLockCommand;
use Domain\Projects\Commands\DeleteProjectStorage\DeleteProjectStorageCommand;
use Domain\Projects\Data\CreateStorageLockData;
use Domain\Projects\Data\DeleteProjectStorageData;
use Domain\Projects\Data\StorageContentsData;
use Domain\Projects\Data\StorageEntryData;
use Domain\Projects\Enums\ProjectStorageStatus;
use Domain\Projects\Enums\StorageEntryType;
use Domain\Projects\Enums\StorageOperationStatus;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Exceptions\StorageWorkWaiting;
use Domain\Projects\Jobs\DeleteProjectVolume;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectStorage;
use Domain\Projects\Resources\StorageOperationResource;
use Domain\Projects\Tests\Support\SeedsStorage;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Tests\Drivers\SeenDocker;

#[Tests(DeleteProjectVolume::class)]
final class DeleteProjectVolumeTest extends EngineTestCase
{
    use SeedsStorage;

    private const string CONTENTS = 'new 12 notes.txt';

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

    public function test_the_delete_waits_while_an_agent_still_writes_and_goes_on_after_it(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $docker = $this->agentsDocker();
        $copy = $this->readyCopy($project, $docker);
        $lockData = CreateStorageLockData::from(['holderName' => 'Ada']);
        $writer = $this->newActor()->getKey();

        $this->dispatch(new CreateStorageLockCommand($project->id, $copy->id, $writer, $lockData));

        $operation = $this->agreedDelete($project, $copy, $docker);

        $this->runJob($project, $operation);

        $waiting = Project::query()->findOrFail($project->id)->getOperation($operation->id);

        $this->assertSame(StorageWorkWaiting::forWriter('Ada')->getMessage(), $waiting->outcome);
        $this->assertSame([], $docker->removedVolumes);
    }

    public function test_files_changed_after_the_owner_looked_keep_the_copy_and_put_it_back_in_use(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $docker = $this->agentsDocker();
        $copy = $this->readyCopy($project, $docker);
        $operation = $this->agreedDelete($project, $copy, $docker);

        $docker->output = self::CONTENTS."\nchanged 0 notes.txt";

        $this->runJob($project, $operation);

        $ended = Project::query()->findOrFail($project->id)->getOperation($operation->id);

        $this->assertSame(StorageOperationStatus::Failed, $ended->status);
        $this->assertSame(ProjectRefused::filesChangedSinceLooked()->getMessage(), $ended->outcome);
        $this->assertSame(ProjectStorageStatus::Ready, $copy->fresh()->status);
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

        $docker->volumes = [
            ...$others,
            new VolumeInspection($made->name, '2026-12-20T10:00:00Z', $made->labels),
        ];

        $this->runJob($project, $operation);

        $ended = Project::query()->findOrFail($project->id)->getOperation($operation->id);

        $this->assertSame(StorageOperationStatus::Failed, $ended->status);
        $this->assertSame([], $docker->removedVolumes);
        $this->assertTrue($docker->inspectVolume($copy->location)->isDefined());
    }

    public function test_the_script_names_what_only_the_folder_holds(): void
    {
        $folder = sys_get_temp_dir().'/contents-'.Str::random(8);
        $git = 'git -c user.name=t -c user.email=t@t';

        File::ensureDirectoryExists($folder);

        Process::path($folder)->run("git init -q -b main && {$git} commit -q --allow-empty -m start")->throw();
        Process::path($folder)->run("git checkout -q -b side && {$git} commit -q --allow-empty -m idea && git checkout -q main")->throw();
        Process::path($folder)->run("echo a > kept.txt && git add kept.txt && {$git} commit -q -m kept && echo b > kept.txt && {$git} stash -q")->throw();
        Process::path($folder)->run("{$git} commit -q --allow-empty -m lost && git reset -q --hard HEAD~1")->throw();

        File::put("{$folder}/.gitignore", "build/\n");
        File::ensureDirectoryExists("{$folder}/build");
        File::put("{$folder}/build/out.txt", 'abc');

        $script = base_path('domain/Projects/resources/checkout/prepare.sh');
        $printed = Process::env(['MODE' => 'contents', 'SOURCE' => $folder])->run(['sh', $script])->throw()->output();
        $entries = StorageContentsData::fromPrinted($printed)->entries;

        $facts = array_map(static fn (StorageEntryData $entry): array => [
            $entry->type,
            $entry->name,
            $entry->amount,
        ], $entries);

        $this->assertSame([StorageEntryType::New, '.gitignore', 7], $facts[0]);
        $this->assertSame([StorageEntryType::Ignored, 'build/out.txt', 3], $facts[1]);
        $this->assertSame([StorageEntryType::SideBranch, 'side', 1], $facts[2]);
        $this->assertSame(StorageEntryType::Stash, $entries[3]->type);
        $this->assertStringStartsWith('stash@{0}', $entries[3]->name);
        $this->assertSame(StorageEntryType::ReflogCommit, $entries[4]->type);
        $this->assertStringEndsWith('lost', $entries[4]->name);
    }

    /**
     * The delete of the copy agreed to its contents, its job held back.
     */
    private function agreedDelete(Project $project, ProjectStorage $copy, SeenDocker $docker): StorageOperationResource
    {
        $docker->output = self::CONTENTS;

        Bus::fake([DeleteProjectVolume::class]);

        $data = DeleteProjectStorageData::from(['agreedDigest' => StorageContentsData::fromPrinted(self::CONTENTS)->digest()]);

        return $this->dispatch(new DeleteProjectStorageCommand($project->id, $copy->id, $data));
    }

    /**
     * Runs the job of the delete's operation.
     */
    private function runJob(Project $project, StorageOperationResource $operation): void
    {
        $job = new DeleteProjectVolume($project->id, $operation->id);

        $job->handle($this->app->make(CommandBus::class));
    }
}
