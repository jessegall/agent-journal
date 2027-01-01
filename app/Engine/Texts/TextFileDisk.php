<?php

declare(strict_types=1);

namespace App\Engine\Texts;

use App\Engine\Domains\RootModel;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Engine\Texts\Exceptions\TextDiskInvalid;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Filesystem\FilesystemManager;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/**
 * Keeps the pictures and files of written texts, each text in a folder of its own. The address of a file is the same in
 * the browser and in an agent's container.
 */
#[Scoped]
final readonly class TextFileDisk
{
    /**
     * The disk the files lie on.
     */
    public const string DISK = 'texts';

    /**
     * What the address of every file begins with.
     */
    public const string ADDRESS = '/uploads/texts';

    /**
     * The most characters of a file's name that are kept.
     */
    private const int NAME_MAXIMUM = 80;

    /**
     * The name of a file whose own name holds no letter or number.
     */
    private const string UNNAMED = 'file';

    public function __construct(private FilesystemManager $disks) {}

    /**
     * Keeps a file of the text and gives its address.
     */
    public function keep(RootModel $text, UploadedFile $file): string
    {
        $folder = self::folderOf($text).'/'.Str::lower((string) Str::ulid());
        $path = (string) $this->disk()->putFileAs($folder, $file, self::nameFor($file));

        return self::ADDRESS.'/'.$path;
    }

    /**
     * Where the file with the name lies on the disk.
     */
    public function pathOf(RootModel $text, string $folder, string $name): string
    {
        return self::folderOf($text)."/{$folder}/{$name}";
    }

    /**
     * Deletes every file of the text once the deletion of the text itself is saved.
     */
    public function deleteAllOf(RootModel $text): void
    {
        $folder = self::folderOf($text);

        $text->getConnection()->afterCommit(fn () => $this->disk()->deleteDirectory($folder));
    }

    /**
     * The disk the files lie on.
     */
    public function disk(): FilesystemAdapter
    {
        $disk = $this->disks->disk(self::DISK);

        if ($disk instanceof FilesystemAdapter) {
            return $disk;
        }

        throw TextDiskInvalid::forName(self::DISK);
    }

    /**
     * The folder of the text's own files.
     */
    private static function folderOf(RootModel $text): string
    {
        $reference = RecordReference::of($text);

        return "{$reference->type}/{$reference->id}";
    }

    /**
     * The file's name in letters, numbers and dashes, so its address never needs other signs.
     */
    private static function nameFor(UploadedFile $file): string
    {
        $original = $file->getClientOriginalName();
        $stem = Str::slug(pathinfo($original, PATHINFO_FILENAME));
        $extension = Str::slug(pathinfo($original, PATHINFO_EXTENSION));
        $name = Option::fromValue(Str::substr($stem, 0, self::NAME_MAXIMUM))->getOrElse(self::UNNAMED);

        foreach (Option::fromValue($extension) as $type) {
            return "{$name}.{$type}";
        }

        return $name;
    }
}
