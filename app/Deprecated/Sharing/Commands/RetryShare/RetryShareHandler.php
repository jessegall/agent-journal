<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Commands\RetryShare;

use App\Deprecated\Sharing\Commands\Support\SharingCommandHandler;
use App\Deprecated\Sharing\Enums\GatewayOperationType;
use App\Deprecated\Sharing\Enums\ShareAuditType;
use App\Deprecated\Sharing\Exceptions\ShareGatewayUnavailable;
use App\Deprecated\Sharing\Models\Share;
use App\Deprecated\Sharing\Models\ShareGatewayOperation;
use App\Deprecated\Sharing\Support\ShareSummary;
use PhpOption\Option;
use App\Deprecated\Sharing\Commands\RetryShare\RetryShareCommand;

/**
 * Locks the share, puts a pending or failed share back to pending, and requests a fresh open of its gateway with an
 * audit; the token and the deadline stay the same.
 *
 * @deprecated
 */
final readonly class RetryShareHandler extends SharingCommandHandler
{
    public function handle(RetryShareCommand $command): ShareSummary
    {
        $owner = $command->actor();

        $share = Share::ownedForUpdate($command->shareId);

        $share->retryOpening();
        $this->queueOpen($share);
        $share->createShareAudit(ShareAuditType::Retried, $owner, null);

        return $share->summary;
    }

    private function queueOpen(Share $share): void
    {
        $configurationId = $share->gatewayConfigurationId();
        $found = Option::fromValue($share->enabledShareGatewayConfiguration);
        $configuration = $found->getOrThrow(ShareGatewayUnavailable::forConfiguration($configurationId));

        ShareGatewayOperation::create($configuration, GatewayOperationType::Open);
    }
}
