<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Engine\Bus\CommandBus;
use App\Engine\Setups\Commands\RecordSetupProgress\RecordSetupProgressCommand;
use App\Engine\Setups\Data\RecordSetupProgressData;
use App\Engine\Setups\Dto\Setup;
use App\Engine\Setups\Dto\SetupPosition;
use App\Engine\Setups\Enums\SetupRunChange;
use App\Engine\Setups\SetupRegistry;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation;

/**
 * Records that the signed-in actor reached a stage of a setup when it opens a page of that stage.
 */
final readonly class RecordSetupStep
{
    /**
     * The header of a partial reload, which a page sends on its own for a live update.
     */
    private const string PARTIAL_RELOAD_HEADER = 'X-Inertia-Partial-Component';

    public function __construct(
        private CommandBus $commands,
        private SetupRegistry $setups,
    ) {}

    /**
     * Handles the request, then records the stage its page belongs to.
     */
    public function handle(Request $request, Closure $next): HttpFoundation\Response
    {
        $response = $next($request);
        $isStepShown = ! $request->headers->has(self::PARTIAL_RELOAD_HEADER) && $response->isSuccessful();

        if ($isStepShown) {
            $this->setups->positionOf($request)->forAll($this->recordStage(...));

            $this->setups->endedBy($request)->forAll($this->recordEnd(...));
        }

        return $response;
    }

    /**
     * Records that the signed-in actor reached the setup's last page, which completes it.
     */
    private function recordEnd(Setup $setup): void
    {
        $data = RecordSetupProgressData::from([
            'change' => SetupRunChange::Complete,
            'stage' => $setup->stageCount(),
        ]);

        $this->commands->dispatch(new RecordSetupProgressCommand($setup->key, $data));
    }

    /**
     * Records that the signed-in actor came this far.
     */
    private function recordStage(SetupPosition $position): void
    {
        $data = RecordSetupProgressData::from([
            'change' => SetupRunChange::Step,
            'stage' => $position->stage,
        ]);

        $this->commands->dispatch(new RecordSetupProgressCommand($position->setup->key, $data));
    }
}
