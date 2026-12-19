<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Data;

use App\Engine\Data\JournalData;
use Illuminate\Contracts\Filesystem\Filesystem;

/**
 * A folder that holds uploaded files.
 */
final class UploadFolderData extends JournalData
{
    /**
     * @param  string  $name  its place under the folder of all uploads, where the stored path of its files starts
     * @param  string  $path  where it lies on the server
     */
    public function __construct(
        public readonly string $name,
        public readonly string $path,
    ) {}

    /**
     * The folder of the name on the disk.
     */
    public static function on(Filesystem $disk, string $name): self
    {
        return new self($name, $disk->path($name));
    }
}
