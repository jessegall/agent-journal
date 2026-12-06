<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\DispatchFixture\CommandMiddleware;

use App\Bus\CommandCall;
use App\Bus\Contracts\CommandMiddleware;
use Closure;
use Tests\Fixtures\Modules\Notes\Support\CommandStepLog;

/**
 * Records every command before its transaction, for the owner order.
 */
final readonly class RecordFixtureDispatch implements CommandMiddleware
{
    public function __construct(private CommandStepLog $steps) {}

    public function handle(CommandCall $call, Closure $next): mixed
    {
        $this->steps->add('cards around all');

        return $next($call);
    }
}
