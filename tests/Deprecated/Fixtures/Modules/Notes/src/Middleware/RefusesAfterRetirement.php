<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Notes\Middleware;

use App\Deprecated\Bus\CommandCall;
use App\Deprecated\Bus\Contracts\CommandMiddleware;
use Tests\Fixtures\Modules\Notes\Exceptions\NoteRefused;
use Closure;

/**
 * Refuses after the handler has returned, inside the transaction, so everything the command wrote rolls back (story
 * 37).
 */
final readonly class RefusesAfterRetirement implements CommandMiddleware
{
    public function handle(CommandCall $call, Closure $next): mixed
    {
        $next($call);

        throw NoteRefused::because('Notes refuses this retirement after the fact.');
    }
}
