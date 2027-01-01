<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Support;

use Domain\Core\Inboxes\Exceptions\InboxRefused;
use Domain\Core\Inboxes\Models\Upload;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/**
 * A sent file written to the uploads disk, in a folder of its own, before the command's transaction; the upload moves
 * it into place.
 */
final class StagedFile
{
    /**
     * The folder of the uploads disk that holds the files written before their command ran.
     */
    public const string FOLDER = 'staging';

    /**
     * Where the file is now.
     */
    private string $path;

    private bool $isKept = false;

    private function __construct(
        private readonly string $folder,
        string $path,
    ) {
        $this->path = $path;
    }

    /**
     * Writes the sent file to a folder of its own under the staging folder.
     */
    public static function of(UploadedFile $file): self
    {
        $name = basename($file->getClientOriginalName());

        if (in_array($name, ['.', '..'], true)) {
            throw InboxRefused::folderName($name);
        }

        $folder = self::FOLDER.'/'.Str::ulid();
        $path = (string) Upload::disk()->putFileAs($folder, $file, $name);

        return new self($folder, $path);
    }

    /**
     * Moves the file into the folder, under its own name, and gives its path there; also after an earlier try moved it.
     */
    public function moveInto(string $folder): string
    {
        $path = $folder.'/'.basename($this->path);

        Upload::disk()->move($this->path, $path);

        $this->path = $path;

        return $path;
    }

    /**
     * Leaves the file where it was moved to, as the upload that names it is saved.
     */
    public function keep(): void
    {
        $this->isKept = true;
    }

    /**
     * Removes its staging folder, and the file unless it is kept.
     */
    public function drop(): void
    {
        if (! $this->isKept) {
            Upload::disk()->delete($this->path);
        }

        Upload::disk()->deleteDirectory($this->folder);
    }
}
