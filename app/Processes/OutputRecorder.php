<?php

declare(strict_types=1);

namespace App\Processes;

use App\Agents\Exceptions\FileUnwritable;
use App\Bus\Answers\AnswerFrames;
use App\Processes\Data\CapturedChunk;
use App\Processes\Data\PartEnd;
use App\Processes\Events\OutputChunkCommitted;
use App\Processes\Exceptions\FileExists;
use App\Processes\Exceptions\OutputStorageFailed;
use App\Processes\Models\OutputChunk;
use App\Processes\Models\PartRun;
use App\Processes\Support\Reads\Contracts\OutputRecorder as OutputRecorderContract;
use App\Processes\Support\Reads\Data\OutputPosition;
use App\Support\Files\Contracts\Files;
use App\Support\Files\Data\FilePath;
use App\Support\Files\Enums\Permissions;
use App\Support\Files\Enums\Place;

/**
 * Keeps every byte a part writes on the private process-output disk: each piece is
 * written append-only to its own file and synced before its row is created, so a row never points at bytes that are
 * not stored. Bytes are stored raw: binary data and carriage returns stay as written.
 */
final readonly class OutputRecorder implements OutputRecorderContract
{
    public const string DISK = 'process-output';

    public function __construct(private Files $files, private AnswerFrames $answers, private ManifestCheck $manifest) {}

    public function append(CapturedChunk $chunk): OutputPosition
    {
        $stream = $chunk->stream->value;
        $offset = $chunk->part->stream_offsets[$stream] ?? 0;

        $relative = "{$chunk->part->process_run_id}/{$chunk->part->id}/{$stream}/".str_pad(
            (string) $offset,
            20,
            '0',
            STR_PAD_LEFT,
        ).'.chunk';

        $this->write(FilePath::in(Place::ProcessOutput, $relative), $chunk->bytes);
        $stored = OutputChunk::create($chunk, $offset, $relative);
        $chunk->part->captureUpTo($stored);
        $this->answers->afterCommit(new OutputChunkCommitted($chunk->part->id, $stream, $offset, $stored->length));

        return new OutputPosition($chunk->stream, $offset + $stored->length);
    }

    public function finish(PartRun $part, PartEnd $end): void
    {
        $part->markCapture($this->manifest->stateOf($part));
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
            $this->files->makeFolder($chunk->parent(), Permissions::OwnerOnly);
            $this->files->create($chunk, $bytes);
        } catch (FileExists $failure) {
            if ($this->files->read($chunk) !== $bytes) {
                throw OutputStorageFailed::forChunk($chunk, $bytes, $failure);
            }
        } catch (FileUnwritable $failure) {
            throw OutputStorageFailed::forChunk($chunk, $bytes, $failure);
        }
    }
}
