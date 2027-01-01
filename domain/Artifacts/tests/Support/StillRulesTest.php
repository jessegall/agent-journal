<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Support;

use Domain\Artifacts\Support\StillRules;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(StillRules::class)]
final class StillRulesTest extends EngineTestCase
{
    use SeedsAccounts;
    use ShowsScreens;

    public function test_one_changed_byte_gives_another_number(): void
    {
        $root = sys_get_temp_dir().'/still-rules-'.bin2hex(random_bytes(6));

        foreach (['src/Still/A.php', 'resources/still/write.sh', 'still.Dockerfile'] as $file) {
            File::ensureDirectoryExists(dirname($root.'/'.$file));

            File::put($root.'/'.$file, 'as it was');
        }

        $before = new StillRules(new Filesystem(), $root, $root.'/record')->number();

        File::put($root.'/src/Still/A.php', 'as it wes');

        $after = new StillRules(new Filesystem(), $root, $root.'/record')->number();

        File::deleteDirectory($root);

        $this->assertNotSame($before, $after);
    }

    public function test_a_change_of_how_a_design_is_played_or_shared_leaves_the_number(): void
    {
        $root = $this->writer();
        $number = static fn (): string => new StillRules(new Filesystem(), $root, $root.'/record')->number();
        $before = $number();

        foreach (['src/Still/PlayWriter.php', 'resources/still/play.js', 'resources/still/release.php'] as $file) {
            File::put($root.'/'.$file, 'something new');
        }

        $this->assertSame($before, $number());
    }

    public function test_a_recorded_number_is_read_without_walking_the_files_until_the_build_records_again(): void
    {
        $root = $this->writer();
        $files = new CountingFilesystem();
        $rules = static fn (): StillRules => new StillRules($files, $root, $root.'/record');

        $rules()->record();

        $recorded = $rules()->number();

        $files->walks = 0;

        $this->assertSame($recorded, $rules()->number());

        File::put($root.'/src/Still/A.php', 'as it wes');

        $this->assertSame($recorded, $rules()->number());
        $this->assertSame(0, $files->walks);

        $rules()->record();

        $this->assertNotSame($recorded, $rules()->number());
    }

    public function test_frames_and_a_publish_walk_no_files_once_the_build_recorded_the_number(): void
    {
        $root = $this->writer();
        $files = new CountingFilesystem();

        $this->app->bind(StillRules::class, static fn (): StillRules => new StillRules($files, $root, $root.'/record'));

        $this->artisan('journal:record-build-values')->assertSuccessful();

        $files->walks = 0;

        Storage::fake('artifacts');

        $this->actor();

        [, , $screen] = $this->publishedScreen();

        foreach ([1, 2] as $visit) {
            $this->get("/artifact-screens/{$screen->id}", [
                'Sec-Fetch-Dest' => 'iframe',
                'Sec-Fetch-Site' => 'same-origin',
            ])->assertOk()->assertSee('Orders', false);
        }

        $this->assertSame(0, $files->walks);
    }

    /**
     * A writer of its own in a folder that goes with the test.
     */
    private function writer(): string
    {
        $root = sys_get_temp_dir().'/still-rules-'.bin2hex(random_bytes(6));

        $this->beforeApplicationDestroyed(static fn (): bool => File::deleteDirectory($root));

        foreach (['src/Still/A.php', 'resources/still/write.sh', 'still.Dockerfile'] as $file) {
            File::ensureDirectoryExists(dirname($root.'/'.$file));

            File::put($root.'/'.$file, 'as it was');
        }

        return $root;
    }
}
