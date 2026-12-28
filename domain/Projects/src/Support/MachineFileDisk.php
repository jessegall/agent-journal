<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Projects\Dto\FolderFile;
use Domain\Projects\Enums\FolderWorkStatus;
use Domain\Projects\Exceptions\FolderFileRefused;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;

/**
 * Reads and writes text files in the folder on the user's machine an agent works in.
 */
final readonly class MachineFileDisk
{
    /**
     * The version of a file that is not there yet.
     */
    public const string MISSING = 'new';

    /**
     * The largest text file that is read or written, in bytes.
     */
    private const int BYTES_LIMIT = 200000;

    /**
     * The script that prints a file with its version, given its path and the most bytes it may have.
     */
    private const string READ_SCRIPT = 'domain/Projects/resources/folder-file/read.sh';

    /**
     * The script that writes its input in place of a file, given its path and the version it still has to have. The new text
     * takes its place in one step and keeps the rights of the file.
     */
    private const string WRITE_SCRIPT = 'domain/Projects/resources/folder-file/write.sh';

    public function __construct(private MachineFolder $folder, private Filesystem $files) {}

    /**
     * The file as it is now; refused when it is not there, too large, or no text.
     */
    public function read(Actor $actor, string $path): FolderFile
    {
        $command = $this->commandOf(self::READ_SCRIPT, $path, (string) self::BYTES_LIMIT);
        $printed = $this->printedBy($actor, $command, $path);

        return new FolderFile(Str::before($printed, "\n"), Str::after($printed, "\n"));
    }

    /**
     * Writes the text in place of the version the agent read; gives the new version.
     */
    public function write(Actor $actor, string $path, string $version, string $text): string
    {
        $command = $this->commandOf(self::WRITE_SCRIPT, $path, $version);

        return trim($this->printedBy($actor, $command, $path, new Some($text)));
    }

    /**
     * The line that runs the script on a machine that does not have it, with its arguments.
     */
    private function commandOf(string $script, string ...$arguments): string
    {
        $words = [$this->files->get(base_path($script)), 'sh', ...$arguments];

        return 'sh -c '.implode(' ', array_map(escapeshellarg(...), $words));
    }

    /**
     * What the command on the file printed; refused with why when it did not end well.
     *
     * @param  Actor  $actor
     * @param  string  $command
     * @param  string  $path
     * @param  Option<string>  $input
     * @return string
     */
    private function printedBy(Actor $actor, string $command, string $path, Option $input = new None()): string
    {
        $work = $this->folder->run($actor, $command, $input)->getOrThrow(FolderFileRefused::busy($path));

        // What the agent hears failed is never done later.
        if (! $work->isOver()) {
            $work = $this->folder->withdraw($actor, $work->id);
        }

        if ($work->status->is(FolderWorkStatus::NotRun)) {
            throw FolderFileRefused::busy($path);
        }

        if (! $work->isOver()) {
            throw FolderFileRefused::stillRuns($path, $work->id);
        }

        $printed = $this->folder->outputOf($work);

        return match ($work->exitCode->getOrElse(-1)) {
            0 => $printed->getOrThrow(FolderFileRefused::failed($path, $printed)),
            3 => throw FolderFileRefused::missing($path),
            4 => throw FolderFileRefused::tooLarge($path),
            5 => throw FolderFileRefused::changed($path),
            default => throw FolderFileRefused::failed($path, $printed),
        };
    }
}
