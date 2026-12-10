<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Notes\Middleware;

use App\Deprecated\Bus\CommandCall;
use App\Deprecated\Bus\Contracts\CommandMiddleware;
use Closure;

/**
 * Trims the body of every message sent, before Chat saves it.
 */
final readonly class TrimMessage implements CommandMiddleware
{
    public function handle(CommandCall $call, Closure $next): mixed
    {
        // A module that may not import the command changes it by its fields, as a module installed later would.
        $fields = get_object_vars($call->command());
        $fields['body'] = trim((string) $fields['body']);
        $class = $call->name();

        return $next($call->replacedBy(new $class(...$fields)));
    }
}
