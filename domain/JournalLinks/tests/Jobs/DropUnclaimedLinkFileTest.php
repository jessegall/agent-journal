<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Jobs;

use Domain\JournalLinks\Jobs\DropUnclaimedLinkFile;
use Domain\JournalLinks\Support\LinkFileDisk;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DropUnclaimedLinkFile::class)]
final class DropUnclaimedLinkFileTest extends EngineTestCase
{
    public function test_a_file_that_is_kept_is_looked_at_again_after_a_day(): void
    {
        Storage::fake(LinkFileDisk::DISK);
        Queue::fake();

        $this->app->make(LinkFileDisk::class)->keep('01link', '01file', static fn (): bool => true);

        Queue::assertPushed(
            static fn (DropUnclaimedLinkFile $job): bool => $job->fileId === '01file' && $job->delay === 86_401,
        );
    }

    public function test_it_removes_the_file_only_once_it_waited_a_day(): void
    {
        $disk = Storage::fake(LinkFileDisk::DISK);

        $disk->put('01link/01file', 'line 1');

        $this->drop();

        $disk->assertExists('01link/01file');

        $this->travel(25)->hours();
        $this->drop();
        $this->drop();

        $disk->assertMissing('01link/01file');
    }

    /**
     * Runs the job now.
     */
    private function drop(): void
    {
        $this->app->call([new DropUnclaimedLinkFile('01link', '01file'), 'handle']);
    }
}
