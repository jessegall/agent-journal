<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Models;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Commands\CreateStorageLock\CreateStorageLockCommand;
use Domain\Projects\Data\CreateStorageLockData;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectStorage;
use Domain\Projects\Models\StorageLock;
use Domain\Projects\Tests\Support\SeedsStorage;
use PHPUnit\Framework\Attributes\TestWith;

#[Tests(StorageLock::class)]
final class StorageLockTest extends EngineTestCase
{
    use SeedsStorage;

    #[TestWith(['/projects', true])]
    #[TestWith(['/projects/atlas', true])]
    #[TestWith(['/projects/zebra', false])]
    #[TestWith(['/projects/atlas/src', true])]
    #[TestWith(['/projects/atlas-old', false])]
    public function test_a_lock_is_near_the_folders_its_scope_keeps(string $location, bool $isNear): void
    {
        $actor = $this->actor();
        $project = $this->readyProject('/projects/atlas');
        $lockData = CreateStorageLockData::new('Ada');

        $this->dispatch(
            new CreateStorageLockCommand(
                $project->id,
                $project->allReadySources()->sole()->id,
                $actor->actorId(),
                $lockData,
            ),
        );

        $storage = new ProjectStorage();

        $storage->location = $location;

        $locks = StorageLock::queryUnder(Project::query());

        $this->assertSame($isNear, $locks->clone()->firstOrFail()->isNear($storage));
        $this->assertSame($isNear, $locks->heldNear($storage)->exists());
    }
}
