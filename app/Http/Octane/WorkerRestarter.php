<?php

declare(strict_types=1);

namespace App\Http\Octane;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Laravel\Octane\FrankenPhp\ServerProcessInspector;
use Override;

/**
 * Reloads the server by letting each worker finish its request and start anew, while the others go on answering.
 */
final class WorkerRestarter extends ServerProcessInspector
{
    /**
     * The longest a reload waits for the requests that still run, in seconds.
     */
    private const int WAIT_SECONDS = 120;

    /**
     * Restarts the workers one after the other. Octane's own way stops the whole server until its longest request ended.
     */
    #[Override]
    public function reloadServer(): void
    {
        try {
            Http::timeout(self::WAIT_SECONDS)->post("{$this->adminUrl()}/frankenphp/workers/restart");
        } catch (ConnectionException) {
            // A server that is gone starts with the new code by itself.
        }
    }
}
