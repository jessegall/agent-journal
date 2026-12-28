<?php

declare(strict_types=1);

namespace Domain\Scripts\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use Domain\Scripts\Runs\CompiledScriptCache;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Raises the shared number of changes to scripts after a save commits, so every process loads the scripts again at its
 * next run. It runs at once, in the process that saved.
 */
final class RaiseCompiledScriptsVersion implements BusMessage, ShouldQueue
{
    use Queueable;

    /**
     * The connection that runs the job at once.
     */
    private const string RUN_AT_ONCE = 'sync';

    public function __construct()
    {
        $this->onConnection(self::RUN_AT_ONCE);
    }

    /**
     * Raises the number.
     */
    public function handle(Repository $cache): void
    {
        $cache->put(CompiledScriptCache::RAISED_KEY, true, CompiledScriptCache::RAISED_SECONDS);

        $cache->increment(CompiledScriptCache::VERSION_KEY);
    }
}
