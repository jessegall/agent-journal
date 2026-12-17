<?php

declare(strict_types=1);

namespace Domain\Projects\Tests;

use App\Engine\Docker\Dto\Mount;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Actors\ActorsApi;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Projects\Support\ProjectFolderSource;
use Domain\Projects\Tests\Support\SeedsNativeHosts;
use Illuminate\Support\Facades\Queue;

#[Tests(ProjectFolderSource::class)]
final class ProjectFolderSourceTest extends EngineTestCase
{
    use SeedsNativeHosts;

    public function test_a_reading_subagent_mounts_the_folder_its_parent_writes_in_read_only_and_takes_no_lock(): void
    {
        Queue::fake([ReplyToMessage::class]);

        [$host] = $this->hostWithCheckout();
        $reader = $this->readerOf($host, $this->mountedRunOf($host, 'claude'));
        $hostActor = $this->domain(ActorsApi::class)->findOrFail($host->actorId);
        $folders = $this->app->make(ProjectFolderSource::class);

        $folders->folderFor($hostActor)->get();

        $locks = $this->countOfLocks();
        $folder = $folders->folderFor($reader)->get();
        $projectMount = collect($folder->mounts)->first(static fn (Mount $mount): bool => $mount->target === ProjectFolderSource::FOLDER);

        $this->assertTrue($projectMount->isReadOnly);
        $this->assertSame($locks, $this->countOfLocks());
    }

    /**
     * How many folder locks are held.
     */
    private function countOfLocks(): int
    {
        return $this->getConnection()->table('storage_locks')->count();
    }
}
