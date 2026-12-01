<?php

declare(strict_types=1);

namespace App\Connections\Integrations\Commands\ReconnectIntegration;

use App\Bus\Contracts\CommandHandler;
use App\Connections\Exceptions\GithubCliRefused;
use App\Connections\Integrations\BrowserHandoff;
use App\Connections\Integrations\ConnectStarts;
use App\Connections\Integrations\Values\InstanceBase;
use App\Models\Connections\IntegrationAccount;
use App\Models\Connections\IntegrationApplication;
use Carbon\CarbonImmutable;

/**
 * Begins a Connect bound to the account's subject; it is refused while a cleanup at the account's client is pending.
 */
final readonly class ReconnectIntegrationHandler implements CommandHandler
{
    public function __construct(private ConnectStarts $starts, private BrowserHandoff $handoff) {}

    public function handle(ReconnectIntegrationCommand $command): string
    {
        $owner = $command->dispatchedBy();
        $now = CarbonImmutable::now();
        $account = IntegrationAccount::findOfOwner($command->accountId, $owner);
        $application = IntegrationApplication::query()->findOrFail($account->application_id);

        // An account of the GitHub CLI is connected again through the CLI, which holds its credential.
        if ($application->isFromGithubCli()) {
            throw GithubCliRefused::reconnectThroughCli();
        }

        $base = InstanceBase::fromHttps($application->canonical_base);
        $attempt = $this->starts->start($owner, $application->provider, $base, $command->requestId, $now);
        $attempt->renew($account);

        return $this->handoff->start($attempt, $now);
    }
}
