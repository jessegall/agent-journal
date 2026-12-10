<?php

declare(strict_types=1);

namespace App\Deprecated\Support;

use App\Deprecated\Support\Files\Contracts\FileService;
use App\Deprecated\Support\Files\Enums\RootFolder;

/**
 * @deprecated
 */
final readonly class WorkerHeartbeat
{
    public function __construct(private FileService $files) {}

    public function record(): void
    {
        $path = getenv('JOURNAL_WORKER_HEARTBEAT');

        if ($this->hasNoHeartbeatPath($path)) {
            return;
        }

        $heartbeat = $this->files->pathIn(RootFolder::Temporary, $path);
        $this->files->write($heartbeat, '');
    }

    /** @phpstan-assert-if-false !=false $path */
    private function hasNoHeartbeatPath(string|false $path): bool
    {
        return $path === false || $path === '';
    }
}
