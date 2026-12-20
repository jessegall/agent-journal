<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Controllers;

use App\Engine\Bus\Contracts\CommandBus;
use Domain\Integrations\Commands\CreateDescribedAccount\CreateDescribedAccountCommand;
use Domain\Integrations\Commands\UpdateDescribedAccount\UpdateDescribedAccountCommand;
use Domain\Integrations\Data\DescribedServiceData;
use Domain\Integrations\Data\ServiceDraftData;
use Domain\Integrations\Http\Requests\SaveServiceRequest;
use Domain\Integrations\Support\ServiceDraftCache;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

/**
 * Saves a reviewed service as an account, or in the place of what its account offered.
 */
final readonly class SaveServiceController
{
    public function __construct(
        private ServiceDraftCache $drafts,
        private CommandBus $commands,
        private Redirector $redirect,
    ) {}

    /**
     * Saves exactly what the draft holds, whatever else the form sends, and opens the account.
     */
    public function __invoke(SaveServiceRequest $request, string $draft): RedirectResponse
    {
        $kept = $this->drafts->get($draft);
        $name = $request->string('name')->trim()->toString();
        $data = $kept->toService($name, $request->chosen());

        $this->save($kept, $data);

        $this->drafts->forget($draft);

        return $this->redirect->route('integrations.show', $kept->accountId);
    }

    /**
     * Gives the account the draft replaces the service, or makes a new account of it.
     */
    private function save(ServiceDraftData $draft, DescribedServiceData $data): void
    {
        if ($draft->isReplacement) {
            $this->commands->dispatch(new UpdateDescribedAccountCommand($draft->accountId, $data));

            return;
        }

        $this->commands->dispatch(new CreateDescribedAccountCommand($data));
    }
}
