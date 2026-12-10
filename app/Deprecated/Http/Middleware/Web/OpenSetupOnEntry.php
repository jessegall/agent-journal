<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Middleware\Web;

use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Setups\Commands\EnterSetups\EnterSetupsCommand;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Whoever opens the journal is offered its setups and taken to the first one still open; when all are set aside or
 * finished, they go on to the page asked for.
 *
 * @deprecated
 */
final readonly class OpenSetupOnEntry
{
    public function __construct(private CommandBus $commands) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $entry = $this->commands->run(new EnterSetupsCommand())->get();

        if (! $entry->hasOpenRun()) {
            return $next($request);
        }

        return redirect()->route('setups.show', ['run' => $entry->firstOpenRunId()]);
    }
}
