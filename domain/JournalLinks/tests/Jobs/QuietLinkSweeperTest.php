<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Jobs;

use Domain\JournalLinks\Jobs\QuietLinkSweeper;
use Domain\JournalLinks\Support\LinkFileDisk;
use Domain\JournalLinks\Support\LinkSecret;
use Domain\JournalLinks\Tests\Support\SeedsJournalLinks;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Storage;
use Mockery;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(QuietLinkSweeper::class)]
final class QuietLinkSweeperTest extends EngineTestCase
{
    use SeedsJournalLinks;

    public function test_a_sweep_with_a_link_and_nothing_due_does_not_open_the_held_file_disk(): void
    {
        $this->hostLink($this->actor(), LinkSecret::make());

        $disk = Mockery::mock(FilesystemAdapter::class);
        $disk->shouldNotReceive('path', 'allFiles', 'files');

        Storage::set(LinkFileDisk::DISK, $disk);

        $this->app->call([new QuietLinkSweeper(), 'handle']);
    }
}
