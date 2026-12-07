<?php

declare(strict_types=1);

namespace App\Sharing\Commands\RetryShare;

use App\Access\Contracts\SharePolicy;
use App\Sharing\Commands\Support\SharingCommandHandler;
use App\Sharing\Enums\GatewayOperationType;
use App\Sharing\Enums\ShareAuditType;
use App\Sharing\Exceptions\ShareGatewayUnavailable;
use App\Sharing\Models\Share;
use App\Sharing\Models\ShareGatewayOperation;
use App\Sharing\Support\ShareSummary;
use PhpOption\Option;

/**
 * Locks the share, puts a pending or failed share back to pending, and requests a fresh open of its gateway with an
 * audit; the token and the deadline stay the same.
 */
final readonly class RetryShareHandler extends SharingCommandHandler
{
    public function __construct(private SharePolicy $policy) {}

    public function handle(RetryShareCommand $command): ShareSummary
    {
        $owner = $command->actor();
        $this->policy->assertEditor($owner);
        $share = Share::ownedForUpdate($command->shareId);
        $share->retryOpening();

        $this->queueOpen($share);
        $share->createShareAudit(ShareAuditType::Retried, $owner, null);

        return $share->summary;
    }

    private function queueOpen(Share $share): void
    {
        $configurationId = $share->gatewayConfigurationId();
        $found = Option::fromValue($share->enabledShareGatewayConfiguration()->first());
        $configuration = $found->getOrThrow(ShareGatewayUnavailable::forConfiguration($configurationId));

        ShareGatewayOperation::create($configuration, GatewayOperationType::Open);
    }
}
