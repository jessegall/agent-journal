<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Projects\Dto\FolderFile;
use Domain\Projects\Exceptions\FolderFileRefused;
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
     * Prints the file's version on the first line and its text after it; ends with 3 without the file and with 4 when it
     * is too large.
     */
    private const string READ = 'f=%s; [ -f "$f" ] || exit 3; [ "$(wc -c < "$f")" -le %d ] || exit 4; sha256sum < "$f" | cut -c1-64; cat -- "$f"';

    /**
     * Writes the input in place of the file when the file still has the version, and prints the new one; ends with 5 when
     * it has another. The new text takes its place in one step and keeps the rights of the file.
     */
    private const string WRITE = 'f=%s; v=%s; mkdir -p -- "$(dirname -- "$f")" && n=$(mktemp -- "$(dirname -- "$f")/.journal-write.XXXXXX") || exit 1; cat > "$n"; now=new; [ ! -f "$f" ] || { now=$(sha256sum < "$f" | cut -c1-64); chmod --reference="$f" "$n"; }; [ "$now" != new ] || chmod 644 "$n"; [ "$now" = "$v" ] || { unlink "$n"; exit 5; }; mv -f -- "$n" "$f" && sha256sum < "$f" | cut -c1-64';

    public function __construct(private MachineFolder $folder) {}

    /**
     * The file as it is now; refused when it is not there, too large, or no text.
     */
    public function read(Actor $actor, string $path): FolderFile
    {
        $command = sprintf(self::READ, escapeshellarg($path), self::BYTES_LIMIT);
        $printed = $this->printedBy($actor, $command, $path);

        return new FolderFile(Str::before($printed, "\n"), Str::after($printed, "\n"));
    }

    /**
     * Writes the text in place of the version the agent read; gives the new version.
     */
    public function write(Actor $actor, string $path, string $version, string $text): string
    {
        $command = sprintf(self::WRITE, escapeshellarg($path), escapeshellarg($version));

        return trim($this->printedBy($actor, $command, $path, new Some($text)));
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
        $work = $this->folder->run($actor, $command, $input);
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
