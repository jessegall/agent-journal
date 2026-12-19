<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Drivers\Dto\CheckoutFileOutput;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Projects\Commands\DeleteScratchVolume\DeleteScratchVolumeCommand;
use App\Engine\Projects\Data\DeleteScratchVolumeData;
use App\Engine\Projects\Dto\FolderSnapshot;
use App\Engine\Projects\Exceptions\ScratchVolumeRefused;
use App\Engine\Projects\Jobs\RemoveScratchVolume;
use App\Engine\Projects\Models\ScratchVolume;
use App\Engine\Projects\ScratchVolumeResolver;
use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Closure;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Tests\Drivers\SeenDocker;

#[CommandTest(DeleteScratchVolumeCommand::class)]
final class DeleteScratchVolumeTest extends EngineTestCase
{
    /**
     * The agreed.
     */
    private const string AGREED = 'agreed-digest';

    /**
     * The notes.
     */
    private const string NOTES = 'my notes.txt';

    /**
     * The contents.
     */
    private const string CONTENTS = "file\nagreed-digest\n12 notes.txt\n";

    /**
     * The changed contents.
     */
    private const string CHANGED_CONTENTS = "file\nanother-digest\n14 notes.txt\n";

    public function test_the_folder_goes_once_it_holds_what_was_agreed_and_the_next_start_makes_a_new_one(): void
    {
        $docker = $this->dockerWith(self::CONTENTS);
        $actorId = $this->actor()->getKey();
        $volume = $this->scratchVolumeOf($actorId);

        $this->deleteFolder();

        $this->assertSame([$volume], $docker->removedVolumes);
        $this->assertDatabaseCount('scratch_volumes', 0);
        $this->assertNotSame($volume, $this->scratchVolumeOf($actorId));
    }

    public function test_files_changed_since_the_user_looked_keep_the_folder(): void
    {
        $docker = $this->dockerWith(self::CHANGED_CONTENTS);

        $this->scratchVolumeOf($this->actor()->getKey());

        $this->assertRefused(ScratchVolumeRefused::filesChangedSinceLooked(), $this->deleteFolder(...));
        $this->assertSame([], $docker->removedVolumes);
        $this->assertDatabaseCount('scratch_volumes', 1);
    }

    public function test_the_folder_of_an_agent_that_still_works_is_kept(): void
    {
        $docker = $this->dockerWith(self::CONTENTS);
        $volume = $this->scratchVolumeOf($this->actor()->getKey());

        $docker->volumesInUse = [$volume];

        $this->assertRefused(ScratchVolumeRefused::inUse(), $this->deleteFolder(...));
        $this->assertSame([], $docker->removedVolumes);
    }

    public function test_a_volume_changed_between_the_delete_and_its_removal_stays(): void
    {
        Bus::fake([RemoveScratchVolume::class]);

        $docker = $this->dockerWith(self::CONTENTS);

        $this->scratchVolumeOf($this->actor()->getKey());

        $this->deleteFolder();

        $docker->output = self::CHANGED_CONTENTS;

        $removal = Bus::dispatched(RemoveScratchVolume::class)->sole();

        $this->assertRefused(ScratchVolumeRefused::filesChangedSinceLooked(), fn () => $this->app->call([
            $removal,
            'handle',
        ]));

        $this->assertSame([], $docker->removedVolumes);
    }

    public function test_the_script_prints_the_entries_with_their_size_and_another_digest_after_a_change(): void
    {
        $folder = sys_get_temp_dir().'/scratch-'.Str::random(8);

        File::ensureDirectoryExists("{$folder}/reports/old");

        File::put("{$folder}/reports/old/a.txt", 'four');
        File::put("{$folder}/".self::NOTES, 'sixsix');

        $first = $this->contentsPrintedFor($folder);

        File::append("{$folder}/reports/old/a.txt", '!');

        $second = $this->contentsPrintedFor($folder);

        File::deleteDirectory($folder);

        $this->assertSame([
            self::NOTES => 6,
            'reports' => 4,
        ], array_column($first->entries, 'bytes', 'name'));

        $this->assertSame([
            self::NOTES => 6,
            'reports' => 5,
        ], array_column($second->entries, 'bytes', 'name'));

        $this->assertNotSame($first->digest, $second->digest);
    }

    /**
     * Asserts that the work is refused for that reason.
     */
    private function assertRefused(ScratchVolumeRefused $reason, Closure $work): void
    {
        $refusal = null;

        try {
            $work();
        } catch (ScratchVolumeRefused $thrown) {
            $refusal = $thrown;
        }

        $this->assertEquals($reason->getMessage(), $refusal?->getMessage());
    }

    /**
     * What the script printed for the folder, as the journal reads it.
     */
    private function contentsPrintedFor(string $folder): FolderSnapshot
    {
        $script = base_path('app/Drivers/resources/checkout-files/checkout-files.sh');

        $printed = Process::env([
            'CHECKOUT' => $folder,
            'MODE' => 'contents',
        ])->run(['sh', $script])->throw()->output();

        return CheckoutFileOutput::fromPrinted($printed)->folderSnapshot();
    }

    /**
     * A Docker whose containers print the contents.
     */
    private function dockerWith(string $snapshot): SeenDocker
    {
        $docker = new SeenDocker();

        $docker->output = $snapshot;

        $this->app->instance(DockerService::class, $docker);

        return $docker;
    }

    /**
     * The name of the actor's scratch volume.
     */
    private function scratchVolumeOf(string $actorId): string
    {
        return $this->app->make(ScratchVolumeResolver::class)->volumeOf($actorId);
    }

    /**
     * Deletes the only scratch volume with the agreed digest.
     */
    private function deleteFolder(): void
    {
        $data = DeleteScratchVolumeData::from(['agreedDigest' => self::AGREED]);

        $this->dispatch(new DeleteScratchVolumeCommand(ScratchVolume::query()->sole()->id, $data));
    }
}
