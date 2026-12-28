<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Actors\Contracts\Actor;
use Domain\Projects\Data\WriteFolderFileData;
use Domain\Projects\Dto\FolderFile;
use Domain\Projects\Exceptions\FolderFileRefused;
use Spatie\LaravelData\Optional;

/**
 * Writes a file through the machine that owns the agent's folder. It waits for that machine, so it never runs inside a
 * command, which would keep its transaction open meanwhile and could write twice.
 */
final readonly class FolderFileWriter
{
    public function __construct(private MachineFileDisk $files) {}

    /**
     * Writes the text if the file still has the given version, and gives its new version.
     */
    public function write(Actor $actor, WriteFolderFileData $data): string
    {
        return $this->files->write($actor, $data->filePath, $data->version, $this->textOf($actor, $data));
    }

    /**
     * The whole text to write: the given one, or that of the file with its piece replaced.
     */
    private function textOf(Actor $actor, WriteFolderFileData $data): string
    {
        if ($data->replace instanceof Optional) {
            return $data->text;
        }

        $file = $this->files->read($actor, $data->filePath);

        return self::replaceIn($file, $data->replace, $data);
    }

    /**
     * Puts the text in place of a piece that occurs exactly once in the file.
     */
    private static function replaceIn(FolderFile $file, string $piece, WriteFolderFileData $data): string
    {
        if (blank($piece) || substr_count($file->text, $piece) !== 1) {
            throw FolderFileRefused::pieceNotFound($data->filePath);
        }

        return str_replace($piece, $data->text, $file->text);
    }
}
