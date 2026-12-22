<?php

declare(strict_types=1);

namespace App\Engine\SystemLog;

use Illuminate\Filesystem\Filesystem;
use Monolog\Handler\RotatingFileHandler;
use Monolog\Level;
use Monolog\LogRecord;
use Override;

/**
 * Writes a log file for each day and keeps those of the last days. A file that reaches its size keeps its newer half, so
 * a day on which much goes wrong never fills the disk and the newest entries are always there.
 */
final class SizedLogFileHandler extends RotatingFileHandler
{
    public function __construct(
        string $filename,
        int $maxFiles,
        private readonly int $sizeLimit,
        int|string|Level $level = Level::Info,
    ) {
        parent::__construct($filename, $maxFiles, $level);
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
     * Once the file holds its size it keeps only its newer half, from the first whole line on, so the entry that filled
     * it stays. The file itself stays, so every process that has it open writes on in it.
     */
    private function clearWhenFull(): void
    {
        $files = new Filesystem();

        clearstatcache(true, $this->url);

        if ($files->size($this->url) < $this->sizeLimit) {
            return;
        }

        $text = $files->get($this->url);
        $half = substr($text, -intdiv($this->sizeLimit, 2));
        $lineStart = strpos($half, "\n");

        $files->put($this->url, $lineStart === false ? '' : substr($half, $lineStart + 1));
    }
}
