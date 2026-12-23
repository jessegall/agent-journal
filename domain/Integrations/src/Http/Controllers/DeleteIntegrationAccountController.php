<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Controllers;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Http\Actions\Contracts\PageCommandDispatcher;
use App\Http\Responses\Contracts\PageActionResponder;
use Domain\Integrations\Commands\DeleteIntegrationAccount\DeleteIntegrationAccountCommand;
use Domain\Integrations\Http\Requests\DeleteIntegrationAccountRequest;
use Domain\Integrations\Models\IntegrationAccount;
use Illuminate\Http\RedirectResponse;

/**
 * Disconnects a connection the viewer manages and goes to the list.
 */
#[Policy(IntegrationAccount::class, Authorize::Delete)]
final readonly class DeleteIntegrationAccountController
{
    public function __construct(private PageCommandDispatcher $commands, private PageActionResponder $responder) {}

    /**
     * Disconnects the account.
     */
    public function __invoke(DeleteIntegrationAccountRequest $request, IntegrationAccount $target): RedirectResponse
    {
        $this->commands->dispatch(new DeleteIntegrationAccountCommand($target->id));

        return $this->responder->afterDelete($target->id, $request->string('notice')->toString());
    }
}
