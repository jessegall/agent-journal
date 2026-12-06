<?php

declare(strict_types=1);

namespace App\Sharing\Commands\RetryShare;

use App\Access\Contracts\SharePolicy;
use App\Resolvers\Sharing\ShareGatewayConfigurationResolver;
use App\Sharing\Commands\Support\SharingCommandHandler;
use App\Sharing\Enums\GatewayOperationType;
use App\Sharing\Enums\ShareAuditType;
use App\Sharing\Models\Share;
use App\Sharing\Models\ShareAudit;
use App\Sharing\Models\ShareGatewayOperation;
use App\Sharing\Support\ShareSummary;
use App\Support\Resolver\Attributes\Resolver;

/**
 * Locks the share, puts a pending or failed share back to pending, and requests a fresh open of its gateway with an
 * audit; the token and the deadline stay the same.
 */
final readonly class RetryShareHandler extends SharingCommandHandler
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private ShareGatewayConfigurationResolver $configuration,

        // ----------[ Dependencies ]----------

        private SharePolicy $policy,

    ) {}

    public function handle(RetryShareCommand $command): ShareSummary
    {
        $owner = $command->dispatchedBy();
        $this->policy->assertEditor($owner);
        $share = Share::ownedForUpdate($command->shareId);
        $share->retryOpening();

        $this->queueOpen($share);
        ShareAudit::create($share, ShareAuditType::Retried, $owner, null);

        return $share->summary;
    }

    private function queueOpen(Share $share): void
    {
        $configurationId = $share->gatewayConfigurationId();
        $configuration = $this->configuration->enabledWithId($configurationId)->one()->resolve();

        ShareGatewayOperation::create($configuration, GatewayOperationType::Open);
    }
}
