<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Controllers;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Http\Actions\Contracts\PageCommandDispatcher;
use Domain\Integrations\Commands\RenewConnectCode\RenewConnectCodeCommand;
use Domain\Integrations\Http\Requests\RenewConnectCodeRequest;
use Domain\Integrations\Models\IntegrationAccount;
use Illuminate\Http\RedirectResponse;

/**
 * Gives a connection the viewer manages a new one-time code and goes back to the page.
 */
#[Policy(IntegrationAccount::class, Authorize::Update)]
final readonly class RenewConnectCodeController
{
    public function __construct(private PageCommandDispatcher $commands) {}

    /**
     * Renews the code once the one it had ran out.
     */
    public function __invoke(RenewConnectCodeRequest $request, IntegrationAccount $target): RedirectResponse
    {
        return $this->commands->dispatchAndGoBack(new RenewConnectCodeCommand($target->id));
    }
}
