<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Commands\CreateProjectCheckout\CreateProjectCheckoutCommand;
use Domain\Projects\Commands\CreateStorageLock\CreateStorageLockCommand;
use Domain\Projects\Data\CreateProjectCheckoutData;
use Domain\Projects\Data\CreateStorageLockData;
use Domain\Projects\Enums\FolderMode;
use Domain\Projects\Enums\ProjectCheckoutStatus;
use Domain\Projects\Enums\StoragePurpose;
use Domain\Projects\Enums\StorageType;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Jobs\PrepareProjectCheckout;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectCheckout;
use Domain\Projects\Tests\Support\SeedsStorage;
use Illuminate\Support\Facades\Bus;

#[CommandTest(CreateProjectCheckoutCommand::class)]
final class CreateProjectCheckoutTest extends EngineTestCase
{
    use SeedsStorage;

    public function test_the_project_folder_is_given_and_prepared_after_the_commit(): void
    {
        $actorId = $this->actor()->getKey();
        $project = $this->readyProject();

        $checkout = $this->createCheckoutFor($project, FolderMode::ProjectFolder);

        $this->assertSame(ProjectCheckoutStatus::Preparing, $checkout->status);
        $this->assertSame($actorId, $checkout->actor_id);
        $this->assertSame($project->getFolderStorage()->id, $checkout->storage_id);

        Bus::assertDispatched(
            PrepareProjectCheckout::class,
            static fn (PrepareProjectCheckout $job): bool => $job->operationId === $checkout->operation_id,
        );
    }

    public function test_a_separate_copy_gets_a_new_volume_and_ends_the_actor_s_folder_checkout(): void
    {
        $this->actor();

        $project = $this->readyProject();

        $folder = $this->createCheckoutFor($project, FolderMode::ProjectFolder);
        $copy = $this->createCheckoutFor($project, FolderMode::SeparateCopy);

        $storage = $project->getStorage($copy->storage_id);

        $this->assertSame(StorageType::Volume, $storage->type);
        $this->assertSame(StoragePurpose::SeparateCopy, $storage->purpose);
        $this->assertSame($project->getFolderStorage()->id, $copy->source_id);
        $this->assertSame(ProjectCheckoutStatus::Ended, $folder->fresh()->status);
    }

    public function test_an_agent_given_a_second_project_leaves_the_first(): void
    {
        $this->actor();

        $first = $this->readyProject('/projects/atlas');
        $second = $this->readyProject('/projects/hermes');

        $before = $this->createCheckoutFor($first, FolderMode::ProjectFolder);
        $after = $this->createCheckoutFor($second, FolderMode::ProjectFolder);

        $this->assertSame(ProjectCheckoutStatus::Ended, $before->fresh()->status);
        $this->assertSame(ProjectCheckoutStatus::Preparing, $after->status);
        $this->assertFalse($first->fresh()->hasActiveCheckoutsOf($after->actor_id));
    }

    public function test_two_agents_share_the_project_folder_while_neither_writes_in_it(): void
    {
        $this->actor();

        $project = $this->readyProject();

        $first = $this->createCheckoutFor($project, FolderMode::ProjectFolder);

        $second = $this->asActor(
            $this->newActor(),
            fn (): ProjectCheckout => $this->createCheckoutFor($project, FolderMode::ProjectFolder),
        );

        $this->assertSame($first->storage_id, $second->storage_id);
    }

    public function test_the_folder_another_agent_writes_in_now_is_refused_with_its_name_and_a_separate_copy_is_not(): void
    {
        $this->actor();

        $project = $this->readyProject();

        $this->dispatch(
            new CreateStorageLockCommand(
                $project->id,
                $project->getFolderStorage()->id,
                $this->newActor()->getKey(),
                CreateStorageLockData::new('Ada'),
            ),
        );

        $copy = $this->asActor(
            $this->newActor(),
            fn (): ProjectCheckout => $this->createCheckoutFor($project, FolderMode::SeparateCopy),
        );

        $this->assertSame(FolderMode::SeparateCopy, $copy->mode);

        $this->expectExceptionObject(ProjectRefused::folderLockedBy('Ada'));

        $this->asActor(
            $this->newActor(),
            fn (): ProjectCheckout => $this->createCheckoutFor($project, FolderMode::ProjectFolder),
        );
    }

    public function test_a_project_without_a_folder_the_agents_reach_is_refused(): void
    {
        $this->actor();

        $this->agentsDocker();

        $project = $this->projectIn('');

        $this->expectExceptionObject(ProjectRefused::sourceUnreachable());

        $this->createCheckoutFor($project, FolderMode::ProjectFolder);
    }

    public function test_a_separate_copy_on_a_disk_without_the_capacity_is_refused(): void
    {
        config(['projects.volume_bytes' => 50 * 1024 ** 3]);

        $this->actor();

        $project = $this->readyProject();

        $this->expectExceptionObject(ProjectRefused::diskFull(50 * 1024 ** 3 - 44040192 * 1024));

        $this->createCheckoutFor($project, FolderMode::SeparateCopy);
    }

    /**
     * The checkout the acting actor gets.
     */
    private function createCheckoutFor(Project $project, FolderMode $mode): ProjectCheckout
    {
        $data = CreateProjectCheckoutData::new($mode);

        $created = $this->dispatch(new CreateProjectCheckoutCommand($project->id, $data));

        return $project->getCheckout($created->id);
    }
}
