<?php

declare(strict_types=1);

namespace App\Engine\SystemLog;

use Monolog\Handler\RotatingFileHandler;
use Monolog\Level;
use Monolog\LogRecord;
use Override;

/**
 * Writes a log file for each day and keeps those of the last days. A file that reaches its size starts over, so a day on
 * which much goes wrong never fills the disk and the newest entries are always there.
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
     * Clears the file once it holds its size. The file itself stays, so every process that has it open writes on in it.
     */
    private function clearWhenFull(): void
    {
        clearstatcache(true, $this->url);

        $isFull = filesize($this->url) >= $this->sizeLimit;

        if ($isFull) {
            file_put_contents($this->url, '');
        }
    }
}
