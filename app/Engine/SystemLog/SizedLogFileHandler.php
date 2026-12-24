<?php

declare(strict_types=1);

namespace App\Engine\SystemLog;

use Illuminate\Filesystem\Filesystem;
use Monolog\Handler\RotatingFileHandler;
use Monolog\Level;
use Monolog\LogRecord;
use Override;

/**
 * Writes a log file for each day and keeps all files of the log together under one size. Half of it is for the newest
 * file, which keeps its newer entries once it is full, and half for the files before it, of which the oldest go first.
 */
final class SizedLogFileHandler extends RotatingFileHandler
{
    /**
     * The date and time format the name of a day's file holds.
     */
    private const string DAY_PATTERN = '-[0-9][0-9][0-9][0-9]-[0-9][0-9]-[0-9][0-9]';

    public function __construct(
        private readonly string $path,
        private readonly int $totalSizeLimit,
        int|string|Level $level = Level::Info,
    ) {
        parent::__construct($path, level: $level);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function write(LogRecord $record): void
    {
        parent::write($record);

        $this->clearWhenFull();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function rotate(): void
    {
        parent::rotate();

        $this->deleteOldest();
    }

    /**
     * The most bytes the newest file holds, and the files before it together.
     */
    private function halfLimit(): int
    {
        return intdiv($this->totalSizeLimit, 2);
    }

    /**
     * Once the newest file is full it keeps only its newer half, from the first whole line on, so the entry that filled
     * it stays. The file itself stays, so every process that has it open writes on in it.
     */
    private function clearWhenFull(): void
    {
        $files = new Filesystem();

        clearstatcache(true, $this->url);

        if ($files->size($this->url) < $this->halfLimit()) {
            return;
        }

        $text = $files->get($this->url);
        $half = substr($text, -intdiv($this->halfLimit(), 2));
        $lineStart = strpos($half, "\n");

        if ($lineStart === false) {
            $files->put($this->url, '');
        } else {
            $files->put($this->url, substr($half, $lineStart + 1));
        }

        $this->deleteOldest();
    }

    /**
     * Deletes the oldest files before the newest one until the rest fits in its half.
     */
    private function deleteOldest(): void
    {
        $files = new Filesystem();
        $size = 0;

        foreach ($this->finishedPaths($files) as $path) {
            if ($files->missing($path)) {
                continue;
            }

            $size += $files->size($path);

            if ($size > $this->halfLimit()) {
                $files->delete($path);
            }
        }
    }

    /**
     * The files of the log before the one written now, the newest first.
     *
     * @param  Filesystem  $files
     * @return list<string>
     */
    private function finishedPaths(Filesystem $files): array
    {
        $extension = $files->extension($this->path);
        $start = substr($this->path, 0, -strlen(".{$extension}"));
        $pattern = $start.self::DAY_PATTERN.".{$extension}";
        $paths = array_diff($files->glob($pattern), [$this->url]);

        rsort($paths);

        return $paths;
    }
}
