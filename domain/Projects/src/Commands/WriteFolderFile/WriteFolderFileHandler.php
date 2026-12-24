<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\WriteFolderFile;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Projects\Dto\FolderFile;
use Domain\Projects\Exceptions\FolderFileRefused;
use Domain\Projects\Support\MachineFileDisk;

/**
 * Writes a file through the machine that owns the agent's folder.
 */
#[Handles(WriteFolderFileCommand::class)]
final readonly class WriteFolderFileHandler extends CommandHandler
{
    public function __construct(private MachineFileDisk $files) {}

    /**
     * Writes the text if the file still has the given version and returns its new version.
     *
     * @param  WriteFolderFileCommand  $command
     * @param  Actor  $actor
     * @return array{version: string}
     */
    public function handle(WriteFolderFileCommand $command, Actor $actor): array
    {
        $data = $command->data;
        $path = $data->filePath;
        $text = $data->text;

        if (is_string($data->replace)) {
            $file = $this->files->read($actor, $path);
            $text = self::replaceIn($file, $data->replace, $text, $path);
        }

        $written = $this->files->write($actor, $path, $data->version, $text);

        return ['version' => $written];
    }

    /**
     * Replaces a piece that occurs exactly once in the file.
     */
    private static function replaceIn(FolderFile $file, string $piece, string $text, string $path): string
    {
        if ($piece === '' || substr_count($file->text, $piece) !== 1) {
            throw FolderFileRefused::pieceNotFound($path);
        }

        return str_replace($piece, $text, $file->text);
    }
}
