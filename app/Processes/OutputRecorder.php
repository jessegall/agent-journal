<?php

declare(strict_types=1);

namespace App\Processes;

use App\Agents\Exceptions\FileUnwritable;
use App\Bus\Results\ResultFrameFactory;
use App\Processes\Dtos\CapturedChunk;
use App\Processes\Dtos\SegmentEnd;
use App\Processes\Events\OutputChunkCommitted;
use App\Processes\Exceptions\ExistingFileRefusal;
use App\Processes\Exceptions\OutputStorageFailed;
use App\Processes\Models\SegmentRun;
use App\Processes\Support\Reads\Contracts\OutputRecorder as OutputRecorderContract;
use App\Processes\Support\Reads\Dtos\OutputPosition;
use App\Support\Files\Contracts\FileService;
use App\Support\Files\Dtos\FilePath;
use App\Support\Files\Enums\Permission;
use App\Support\Files\Enums\RootFolder;
use PhpOption\Option;

/**
 * Keeps every byte a segment writes on the private process-output disk: each piece is
 * written append-only to its own file and synced before its row is created, so a row never points at bytes that are
 * not stored. Bytes are stored raw: binary data and carriage returns stay as written.
 */
final readonly class OutputRecorder implements OutputRecorderContract
{
    public const string DISK = 'process-output';

    public function __construct(
        private FileService $files,
        private ResultFrameFactory $replies,
        private ManifestCheck $manifest,
    ) {}

    public function append(CapturedChunk $chunk): OutputPosition
    {
        $stream = $chunk->stream->value;
        $offset = Option::fromArraysValue($chunk->segment->stream_offsets, $stream)->getOrElse(0);

        $relative = "{$chunk->segment->process_run_id}/{$chunk->segment->id}/{$stream}/".str_pad(
            (string) $offset,
            20,
            '0',
            STR_PAD_LEFT,
        ).'.chunk';

        $this->write(FilePath::in(RootFolder::ProcessOutput, $relative), $chunk->bytes);
        $stored = $chunk->segment->createOutputChunk($chunk, $offset, $relative);
        $chunk->segment->captureUpTo($stored);
        $this->replies->afterCommit(new OutputChunkCommitted($chunk->segment->id, $stream, $offset, $stored->length));

        return new OutputPosition($chunk->stream, $offset + $stored->length);
    }

    public function finish(SegmentRun $segment, SegmentEnd $end): void
    {
        $segment->markCapture($this->manifest->stateOf($segment));
    }

    /**
     * Publishes a chunk once, whole: its folder is the owner's and an existing chunk is never overwritten. A chunk a
     * crashed attempt left with these very bytes is taken as it is; other bytes, or a full disk, keep the last boundary.
     *
     * @throws OutputStorageFailed
     */
    private function write(FilePath $chunk, string $bytes): void
    {
        try {
            $this->files->makeFolder($chunk->parent(), Permission::OwnerOnly);
            $this->files->create($chunk, $bytes);
        } catch (ExistingFileRefusal $failure) {
            if ($this->hasDifferentChunk($chunk, $bytes)) {
                throw OutputStorageFailed::forChunk($chunk, $bytes, $failure);
            }
        } catch (FileUnwritable $failure) {
            throw OutputStorageFailed::forChunk($chunk, $bytes, $failure);
        }
    }

    private function hasDifferentChunk(\App\Support\Files\Dtos\FilePath $chunk, string $bytes): bool
    {
        return $this->files->read($chunk) !== $bytes;
    }
}
