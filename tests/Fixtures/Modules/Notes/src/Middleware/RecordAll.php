<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Notes\Middleware;

use App\Deprecated\Bus\CommandCall;
use App\Deprecated\Bus\Contracts\CommandMiddleware;
use Closure;
use Tests\Fixtures\Modules\Notes\Support\CommandStepLog;

/**
 * Records every command before its transaction.
 */
final readonly class RecordAll implements CommandMiddleware
{
    public function __construct(private CommandStepLog $steps) {}

    public function handle(CommandCall $call, Closure $next): mixed
    {
        $this->steps->add('notes around all');

        return $next($call);
    }
}
