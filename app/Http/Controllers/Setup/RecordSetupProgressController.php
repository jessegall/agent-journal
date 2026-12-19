<?php

declare(strict_types=1);

namespace App\Http\Controllers\Setup;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Setups\Commands\RecordSetupProgress\RecordSetupProgressCommand;
use App\Engine\Setups\Dto\Setup;
use App\Engine\Setups\Enums\SetupRunChange;
use App\Engine\Setups\SetupRegistry;
use App\Http\Requests\RecordSetupProgressRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

/**
 * Skips, completes or restarts the signed-in actor's run through a setup.
 */
final readonly class RecordSetupProgressController
{
    public function __construct(
        private CommandBus $commands,
        private SetupRegistry $setups,
        private Redirector $redirect,
    ) {}

    /**
     * Records the change and goes on: to the setup's first stage after a restart, home otherwise.
     */
    public function __invoke(RecordSetupProgressRequest $request): RedirectResponse
    {
        $setup = $this->setupOf($request->setupKey());
        $data = $request->change();

        $this->commands->dispatch(new RecordSetupProgressCommand($setup->key, $data));

        return $this->redirect->to($this->nextHrefOf($setup, $data->change));
    }

    /**
     * The setup of the key; not found for a setup the journal does not offer.
     */
    private function setupOf(string $key): Setup
    {
        return $this->setups->find($key)->getOrCall(static fn (): never => abort(404));
    }

    /**
     * Where the actor goes after the change: the first stage after a restart, home otherwise.
     */
    private function nextHrefOf(Setup $setup, SetupRunChange $change): string
    {
        if ($change->is(SetupRunChange::Restart)) {
            return $setup->hrefOf(1);
        }

        return route('home');
    }
}
