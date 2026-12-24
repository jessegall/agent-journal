<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\CreateIntegrationCall;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Integrations\Data\CreateIntegrationCallData;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Models\IntegrationCall;

#[Handles(CreateIntegrationCallCommand::class)]
final readonly class CreateIntegrationCallHandler extends CommandHandler
{
    /**
     * Keeps the call, and on the account whether its service still takes the saved sign-in.
     */
    public function handle(IntegrationAccount $account, CreateIntegrationCallData $data): IntegrationCall
    {
        $account->noteSignInOf($data);

        return IntegrationCall::create($account, $data);
    }
}
