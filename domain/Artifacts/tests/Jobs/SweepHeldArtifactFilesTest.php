<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Jobs;

use Domain\Artifacts\Jobs\SweepHeldArtifactFiles;
use Domain\Artifacts\Support\ArtifactDisk;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(SweepHeldArtifactFiles::class)]
final class SweepHeldArtifactFilesTest extends EngineTestCase
{
    public function test_every_file_held_for_more_than_an_hour_goes_and_a_newer_one_stays(): void
    {
        $disk = Storage::fake('artifacts');

        foreach (range(1, 501) as $number) {
            $disk->put("held/{$number}", 'left behind');
            touch($disk->path("held/{$number}"), now()->subMinutes(61)->getTimestamp());
        }

        $disk->put('held/new', 'on its way');

        $this->sweep();

        $this->assertSame(['held/new'], $disk->allFiles());
    }

    public function test_what_a_check_of_a_zip_left_behind_takes_room_until_it_goes(): void
    {
        Storage::fake('artifacts');

        $disk = $this->app->make(ArtifactDisk::class);
        $source = tmpfile();

        fwrite($source, 'left behind');
        rewind($source);

        $disk->holdOfZip($source, 100, 'README.md');

        fclose($source);

        $this->assertSame(11, $disk->bytesHeldOfZips());

        $this->travel(61)->minutes();
        $this->sweep();

        $this->assertSame(0, $disk->bytesHeldOfZips());
    }

    /**
     * Runs the sweep now.
     */
    private function sweep(): void
    {
        $this->app->call([new SweepHeldArtifactFiles(), 'handle']);
    }
}
