<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Notes\Middleware;

use App\Deprecated\Bus\CommandCall;
use App\Deprecated\Bus\Contracts\CommandMiddleware;
use Tests\Fixtures\Modules\Notes\Exceptions\NoteRefused;
use Closure;
use Tests\Fixtures\Modules\Notes\Support\CommandStepLog;

/**
 * A quota a module puts on another owner's exported command: refuses StartPlan before it runs.
 */
final readonly class LimitPlanStart implements CommandMiddleware
{
    public function __construct(private CommandStepLog $steps) {}

    public function handle(CommandCall $call, Closure $next): mixed
    {
        $this->steps->add('notes limits plan starts');

        throw NoteRefused::because('This journal has started all the plans its quota allows today.');
    }
}
