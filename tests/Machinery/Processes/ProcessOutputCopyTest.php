<?php

declare(strict_types=1);

namespace Tests\Machinery\Processes;

use App\Bus\Contracts\CommandBus;
use App\Processes\Commands\RecordRunChunk\RecordRunChunkCommand;
use App\Processes\Dtos\SegmentKey;
use App\Processes\Enums\OutputStream;
use App\Processes\ProcessOutputCopy;
use App\Support\Files\Contracts\FileService;
use App\Support\Files\Enums\RootFolder;
use Illuminate\Support\Facades\File;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\Files\UsesTemporaryRootFolders;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * Moving the output storage: every recorded chunk is copied from the old folder only when its bytes match its record,
 * and each chunk missing or changed is named.
 */
#[TestsMachinery(ProcessOutputCopy::class)]
final class ProcessOutputCopyTest extends TestCase
{
    use RefreshHookDatabase;
    use UsesTemporaryRootFolders;

    public function test_matching_chunks_are_copied_and_a_changed_one_is_named(): void
    {
        $root = $this->useTemporaryFolderFor(RootFolder::ProcessOutput);
        $old = $this->useTemporaryFolderFor(RootFolder::Temporary).'/old-output';
        $run = $this->journal->owner()->agent('Runner')->actAs('Runner')
            ->processRun('Read', 'cat composer.json')
            ->runningSegment('Read', new SegmentKey(1, 1, 'cat'))
            ->processRunCalled('Read');
        $bus = $this->app->make(CommandBus::class);
        $bus->run(new RecordRunChunkCommand($run->id, 1, 1, 'cat', OutputStream::Stdout, 0, base64_encode('hello ')));
        $bus->run(new RecordRunChunkCommand($run->id, 1, 1, 'cat', OutputStream::Stdout, 6, base64_encode('world')));
        File::moveDirectory($root, $old);
        File::makeDirectory($root, 0o700);
        $changed = "{$run->id}/{$this->journal->segmentOf('Read', 1)->id}/stdout/".str_pad('6', 20, '0', STR_PAD_LEFT).'.chunk';
        File::put("{$old}/{$changed}", 'WORLD');

        $faults = $this->app->make(ProcessOutputCopy::class)->copyFrom($this->app->make(FileService::class)->filePathOf($old));

        $this->assertCount(1, $faults);
        $this->assertStringContainsString($changed, $faults[0]);
        $this->assertSame('hello ', File::get(dirname("{$root}/{$changed}").'/'.str_pad('0', 20, '0', STR_PAD_LEFT).'.chunk'));
        $this->assertFileDoesNotExist("{$root}/{$changed}");
    }
}
