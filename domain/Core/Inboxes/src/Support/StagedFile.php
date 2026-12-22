<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Support;

use Domain\Core\Inboxes\Models\Upload;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/**
 * A sent file already written to the uploads disk, in a folder of its own, before its chat is locked; the upload
 * moves it into place.
 */
final readonly class StagedFile
{
    /**
     * The folder of the uploads disk that holds the files written before their chat was locked.
     */
    public const string FOLDER = 'staging';

    private function __construct(
        private string $path,
    ) {}

    /**
     * Writes the sent file to a folder of its own under the staging folder.
     */
    public static function of(UploadedFile $file): self
    {
        $folder = self::FOLDER.'/'.Str::ulid();

        return new self((string) Upload::disk()->putFileAs($folder, $file, basename($file->getClientOriginalName())));
    }

    /**
     * Moves the file into the folder, under its own name, and gives its path there.
     */
    public function moveInto(string $folder): string
    {
        $path = $folder.'/'.basename($this->path);

        Upload::disk()->move($this->path, $path);

        return $path;
    }

    /**
     * Removes its staging folder with what is still in it.
     */
    public function drop(): void
    {
        Upload::disk()->deleteDirectory(dirname($this->path));
    }
}
