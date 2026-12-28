<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Jobs;

use Domain\JournalLinks\Jobs\QuietLinkSweeper;
use Domain\JournalLinks\Support\LinkFileStore;
use Domain\JournalLinks\Support\LinkSecret;
use Domain\JournalLinks\Tests\Support\SeedsJournalLinks;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(QuietLinkSweeper::class)]
final class QuietLinkSweeperTest extends EngineTestCase
{
    use SeedsJournalLinks;

    public function test_a_sweep_without_any_link_does_not_open_the_held_file_disk(): void
    {
        Storage::shouldReceive('disk')->with(LinkFileStore::DISK)->never();

        $this->app->call([new QuietLinkSweeper(), 'handle']);
    }

    public function test_a_sweep_with_a_link_removes_only_the_files_older_than_a_day(): void
    {
        $user = $this->actor();
        $link = $this->hostLink($user, LinkSecret::make());
        $disk = Storage::fake(LinkFileStore::DISK);
        $old = "{$link->id}/old";
        $recent = "{$link->id}/recent";

        $disk->put($old, 'old');
        $disk->put($recent, 'recent');
        touch($disk->path($old), now()->subHours(25)->getTimestamp());

        $this->app->call([new QuietLinkSweeper(), 'handle']);

        $disk->assertMissing($old);
        $disk->assertExists($recent);
    }
}
