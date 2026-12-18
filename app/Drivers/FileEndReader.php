<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Engine\Files\JournalFilesystem;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Parsing\MatchRemover;

/**
 * Reads the end of a file, so a large file is never read whole.
 */
final readonly class FileEndReader
{
    /**
     * The bytes that finish a character whose first byte lies before the part read.
     */
    private const string BROKEN_START = '/^[\\x80-\\xBF]+/';

    public function __construct(private JournalFilesystem $files) {}

    /**
     * The file's last bytes, at most the limit and never half a character; none when there is no such file or nothing
     * in it.
     *
     * @param  string  $path
     * @param  int  $bytesLimit
     * @return Option<string>
     */
    public function read(string $path, int $bytesLimit): Option
    {
        if ($this->holdsNothing($path)) {
            return None::create();
        }

        $end = $this->files->endOf($path, $bytesLimit);
        $whole = MatchRemover::remove(self::BROKEN_START, $end);

        return new Some(mb_scrub($whole, 'UTF-8'));
    }

    /**
     * Whether there is no such file, or nothing in it.
     */
    private function holdsNothing(string $path): bool
    {
        return $this->files->missing($path) || $this->files->size($path) === 0;
    }
}
