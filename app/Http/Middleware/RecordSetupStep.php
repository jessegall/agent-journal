<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Engine\Bus\CommandBus;
use App\Engine\Setups\Commands\RecordSetupProgress\RecordSetupProgressCommand;
use App\Engine\Setups\Data\RecordSetupProgressData;
use App\Engine\Setups\Enums\SetupRunChange;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation;

/**
 * Records that the signed-in actor reached a stage of a setup when it opens that stage's page.
 */
final readonly class RecordSetupStep
{
    /**
     * The header of a partial reload, which a page sends on its own for a live update.
     */
    private const string PARTIAL_RELOAD_HEADER = 'X-Inertia-Partial-Component';

    public function __construct(
        private CommandBus $commands,
    ) {}

    /**
     * Handles the request, then records the stage reached of the setup the route names.
     */
    public function handle(Request $request, Closure $next, string $setup, string $stage): HttpFoundation\Response
    {
        $response = $next($request);
        $isStepShown = ! $request->headers->has(self::PARTIAL_RELOAD_HEADER) && $response->isSuccessful();

        if (! $isStepShown) {
            return $response;
        }

        $data = RecordSetupProgressData::from(['change' => SetupRunChange::Step, 'stage' => (int) $stage]);
        $this->commands->dispatch(new RecordSetupProgressCommand($setup, $data));

        return $response;
    }
}
