<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Notes\Middleware;

use App\Deprecated\Bus\CommandCall;
use App\Deprecated\Bus\Contracts\CommandMiddleware;
use Tests\Fixtures\Modules\Notes\Exceptions\NoteRefused;
use Closure;

/**
 * Refuses every command it sees, before anything is written.
 */
final readonly class RefusesAll implements CommandMiddleware
{
    public function handle(CommandCall $call, Closure $next): mixed
    {
        throw NoteRefused::because('Refused by the test middleware.');
    }
}
