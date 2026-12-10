<?php

declare(strict_types=1);

namespace App\Http\Middleware\Web;

use App\Agents\Enums\AccessType;
use App\Bus\Contracts\CommandBus;
use App\Records\Models\SettingsRecord;
use App\Setups\Commands\EnterSetups\EnterSetupsCommand;
use Closure;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The owner opening the journal is offered its setups and taken to the first one still open; anyone else, and an
 * owner whose setups are all set aside or finished, goes on to the page asked for.
 */
final readonly class OpenSetupOnEntry
{
    public function __construct(private Gate $gate, private CommandBus $commands) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($this->gate->denies(AccessType::Update->ability(), SettingsRecord::class)) {
            return $next($request);
        }

        $entry = $this->commands->run(new EnterSetupsCommand())->get();

        if (! $entry->hasOpenRun()) {
            return $next($request);
        }

        return redirect()->route('setups.show', ['run' => $entry->firstOpenRunId()]);
    }
}
