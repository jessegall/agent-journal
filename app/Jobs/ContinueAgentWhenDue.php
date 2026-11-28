<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Agents\Drivers\Work\RequestRetries;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Runs one retry row once its time has come; the row names the request and the version it retries.
 */
final class ContinueAgentWhenDue implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly string $attemptId) {}

    public function handle(RequestRetries $retries): void
    {
        $retries->runDue($this->attemptId);
    }
}
