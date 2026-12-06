<?php

declare(strict_types=1);

namespace App\Processes;

use App\Processes\Models\OutputChunk;
use App\Resolvers\Processes\OutputChunkResolver;
use App\Support\Files\Contracts\FileService;
use App\Support\Files\Dtos\FilePath;
use App\Support\Files\Enums\Permission;
use App\Support\Files\Enums\RootFolder;
use App\Support\Resolver\Attributes\Resolver;

/**
 * Brings every recorded chunk into the output disk's root and checks it there against its record, for a move of the
 * output storage while its writers are stopped: a chunk is copied only from bytes that match its record, never over
 * one already there, and each chunk that is missing or differs is named before anything switches to the new root.
 */
final readonly class ProcessOutputCopy
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private OutputChunkResolver $chunk,

        // ----------[ Dependencies ]----------

        private FileService $files,

    ) {}

    /**
     * Copies each chunk missing from the root from the old folder, then checks every chunk; the faults it found.
     *
     * @return list<string>
     */
    public function copyFrom(FilePath $oldRoot): array
    {
        $faults = [];
        $after = '';

        do {
            $page = $this->chunk->pageAfter($after)->resolve();

            foreach ($page as $chunk) {
                $fault = $this->bring($chunk, $oldRoot);

                if ($fault !== '') {
                    $faults[] = $fault;
                }

                $after = $chunk->id;
            }
        } while ($page->isNotEmpty());

        return $faults;
    }

    private function bring(OutputChunk $chunk, FilePath $oldRoot): string
    {
        $target = FilePath::in(RootFolder::ProcessOutput, $chunk->storage_path);

        if (! $this->files->exists($target)) {
            $source = $oldRoot->child($chunk->storage_path);

            if (! $this->files->exists($source) || ! $this->matches($chunk, $this->files->read($source))) {
                return "{$chunk->storage_path}: the old folder holds no copy that matches its record";
            }

            $this->files->makeFolder($target->parent(), Permission::OwnerOnly);
            $this->files->create($target, $this->files->read($source), Permission::OwnerOnly);
        }

        if ($this->matches($chunk, $this->files->read($target))) {
            return '';
        }

        return "{$chunk->storage_path}: the stored bytes differ from its record in size or digest";
    }

    private function matches(OutputChunk $chunk, string $bytes): bool
    {
        return strlen($bytes) === $chunk->length && hash('sha256', $bytes) === $chunk->checksum;
    }
}
