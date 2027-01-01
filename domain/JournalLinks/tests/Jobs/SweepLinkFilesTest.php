<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Jobs;

use Domain\JournalLinks\Jobs\SweepLinkFiles;
use Domain\JournalLinks\Support\LinkFileDisk;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(SweepLinkFiles::class)]
final class SweepLinkFilesTest extends EngineTestCase
{
    public function test_every_file_that_waited_longer_than_a_day_goes_also_without_any_link(): void
    {
        $disk = Storage::fake(LinkFileDisk::DISK);

        foreach (range(1, 501) as $number) {
            $disk->put("01link/{$number}", 'old');
            touch($disk->path("01link/{$number}"), now()->subHours(25)->getTimestamp());
        }

        $disk->put('01link/recent', 'recent');

        $this->app->call([new SweepLinkFiles(), 'handle']);

        $this->assertSame(['01link/recent'], $disk->allFiles());
    }
}
