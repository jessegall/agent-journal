<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Controllers;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Contracts\CommandBus;
use App\Http\Responses\Contracts\PageActionResponder;
use Domain\Integrations\Commands\RestoreIntegrationDefinition\RestoreIntegrationDefinitionCommand;
use Domain\Integrations\Data\RestoreIntegrationDefinitionData;
use Domain\Integrations\Data\ServiceDraftData;
use Domain\Integrations\Http\Requests\IntegrationVersionRequest;
use Domain\Integrations\Http\Support\ServiceStep;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Support\ServiceDraftCache;
use Illuminate\Http\RedirectResponse;

/**
 * Undoes the newest version of an integration.
 */
#[Policy(IntegrationAccount::class, Authorize::Update)]
final readonly class UndoIntegrationVersionController
{
    public function __construct(
        private ServiceDraftCache $drafts,
        private CommandBus $commands,
        private PageActionResponder $responses,
    ) {}

    /**
     * Brings the version before back at once; one with another address or sign-in takes the key again first.
     */
    public function __invoke(IntegrationVersionRequest $request): RedirectResponse
    {
        $service = $request->account()->getDescribedService();
        $before = $service->serviceBefore($request->version());

        if ($before->definition->takesSignInOf($service->definition)) {
            $data = RestoreIntegrationDefinitionData::new($request->version());

            $this->commands->dispatch(new RestoreIntegrationDefinitionCommand($service->id, $data));

            return $this->responses->back();
        }

        $draft = ServiceDraftData::ofRestored($before);

        $this->drafts->keep($draft);

        return $this->responses->backWithDialog(ServiceStep::firstOf($draft));
    }
}
