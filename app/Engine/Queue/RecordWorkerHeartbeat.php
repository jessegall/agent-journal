<?php

declare(strict_types=1);

namespace App\Engine\Queue;

use App\Engine\Options\Option;
use Illuminate\Container\Attributes\Config;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Queue\Events\Looping;

/**
 * Touches the queue worker's heartbeat file on every loop, so the container's health check sees the worker alive.
 */
final readonly class RecordWorkerHeartbeat
{
    public function __construct(
        private Filesystem $files,
        #[Config('journal.worker_heartbeat')]
        private string|null $heartbeat = null,
    ) {}

    /**
     * Touches the heartbeat file when the worker has one.
     */
    public function handle(Looping $event): void
    {
        $this->touch();
    }

    /**
     * Touches the heartbeat file when the process has one, for a process that loops without a queue worker's events.
     */
    public function touch(): void
    {
        $path = Option::fromValue($this->heartbeat)->filter(self::isNamed(...));

        foreach ($path as $file) {
            $this->files->ensureDirectoryExists(dirname($file));

            $this->files->put($file, implode([]));
        }
    }

    /**
     * Whether the setting names a file.
     */
    private static function isNamed(string $path): bool
    {
        return Option::fromValue($path)->isDefined();
    }
}
