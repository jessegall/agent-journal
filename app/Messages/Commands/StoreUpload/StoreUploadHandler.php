<?php

declare(strict_types=1);

namespace App\Messages\Commands\StoreUpload;

use App\Bus\Contracts\CommandHandler;
use App\Messages\Models\Upload;
use App\Support\Files\Dtos\FilePath;
use App\Support\Files\Enums\RootFolder;
use App\Support\Files\FileService;
use Illuminate\Support\Str;

/**
 * Moves the sent file from the temporary folder into the uploads root folder under a name of its own, and records it as the
 * actor's upload.
 *
 * @deprecated
 */
final readonly class StoreUploadHandler implements CommandHandler
{
    public function __construct(private FileService $files) {}

    public function handle(StoreUploadCommand $command): Upload
    {
        $file = $command->file;

        $storedPath = strtolower((string) Str::ulid());
        $received = $this->files->pathIn(RootFolder::Temporary, $file->temporaryPath);
        $stored = FilePath::in(RootFolder::Uploads, $storedPath);

        $this->files->move($received, $stored);

        return Upload::create($command->actor(), $file->name, $file->mimeType, $file->size, $storedPath);
    }
}
