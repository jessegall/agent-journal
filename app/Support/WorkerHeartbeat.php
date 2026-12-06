<?php

declare(strict_types=1);

namespace App\Support;

use App\Support\Files\Contracts\FileService;
use App\Support\Files\Enums\RootFolder;

final readonly class WorkerHeartbeat
{
    public function __construct(private FileService $files) {}

    public function record(): void
    {
        $path = getenv('JOURNAL_WORKER_HEARTBEAT');

        if ($path === false || $path === '') {
            return;
        }

        $heartbeat = $this->files->pathIn(RootFolder::Temporary, $path);
        $this->files->write($heartbeat, '');
    }
}
