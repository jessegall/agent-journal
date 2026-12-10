<?php

declare(strict_types=1);

namespace App\Processes;

use App\Agents\Exceptions\FileUnwritable;
use App\Processes\Enums\OutputStream;
use App\Processes\Exceptions\ExistingFileRefusal;
use App\Processes\Exceptions\OutputStorageFailed;
use App\Support\Files\Contracts\FileService;
use App\Support\Files\Dtos\FilePath;
use App\Support\Files\Enums\Permission;
use App\Support\Files\Enums\RootFolder;

/**
 * Keeps every byte a segment writes on the private process-output disk: each piece is
 * written append-only to its own file and synced before its row is created, so a row never points at bytes that are
 * not stored. Bytes are stored raw: binary data and carriage returns stay as written.
 *
 * @deprecated
 */
final readonly class OutputRecorder
{
    public const string DISK = 'process-output';

    public function __construct(private FileService $files) {}

    /**
     * Writes the bytes of one stream of a segment at their offset and answers the chunk's path on the output disk.
     *
     * @throws OutputStorageFailed
     */
    public function writeChunk(
        string $runId,
        string $segmentId,
        OutputStream $stream,
        int $offset,
        string $bytes,
    ): string {
        $paddedOffset = str_pad((string) $offset, 20, '0', STR_PAD_LEFT);
        $relative = "{$runId}/{$segmentId}/{$stream->value}/{$paddedOffset}.chunk";
        $path = FilePath::in(RootFolder::ProcessOutput, $relative);

        $this->write($path, $bytes);

        return $relative;
    }

    /**
     * Publishes a chunk once, whole: its folder is the owner's and an existing chunk is never overwritten. A chunk a
     * crashed attempt left with these very bytes is taken as it is; other bytes, or a full disk, keep the last
     * boundary.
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

    private function hasDifferentChunk(FilePath $chunk, string $bytes): bool
    {
        return $this->files->read($chunk) !== $bytes;
    }
}
