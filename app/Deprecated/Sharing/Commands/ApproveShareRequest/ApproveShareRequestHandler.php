<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Commands\ApproveShareRequest;

use App\Deprecated\Resolvers\Sharing\ShareResolver;
use App\Deprecated\Sharing\Commands\Support\GrantsShares;
use App\Deprecated\Sharing\Commands\Support\SharingCommandHandler;
use App\Deprecated\Sharing\Enums\GatewayOperationType;
use App\Deprecated\Sharing\Enums\ShareAuditType;
use App\Deprecated\Sharing\Exceptions\ShareProposalUnavailable;
use App\Deprecated\Sharing\Models\Share;
use App\Deprecated\Sharing\Models\ShareGatewayOperation;
use App\Deprecated\Sharing\Support\Share\ShareDuration;
use App\Deprecated\Sharing\Support\Share\ShareRecordRegistry;
use App\Deprecated\Sharing\Support\Share\ShareToken;
use App\Deprecated\Sharing\Support\ShareSummary;
use App\Deprecated\Support\Reads\Contracts\ReadMeter;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use Carbon\CarbonImmutable;
use App\Deprecated\Sharing\Commands\ApproveShareRequest\ApproveShareRequestCommand;

/**
 * @deprecated
 */
final readonly class ApproveShareRequestHandler extends SharingCommandHandler
{
    use GrantsShares;

    /**
     * @param  ShareResolver<Share>  $share
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private ShareResolver $share,

        // ----------[ Dependencies ]----------

        private ShareRecordRegistry $shareRecords,
        private ReadMeter $meter,

    ) {}

    /**
     * @throws ShareProposalUnavailable when the proposal is not open or the preview shows another root
     */
    public function handle(ApproveShareRequestCommand $command): ShareSummary
    {
        $owner = $command->actor();
        $proposalId = $command->shareId;

        $duration = ShareDuration::of($command->minutesUntilExpiry);
        $consumed = $this->consumePreview($owner, $command->previewId, $command->previewDigest);

        $this->assertLiveSlotFree();

        $proposal = $this->share->byId($command->shareId)->resolve();

        if (! $proposal->isProposedNow()) {
            throw ShareProposalUnavailable::for($proposalId);
        }

        if (! $proposal->root->isSameAs($consumed->root)) {
            throw ShareProposalUnavailable::forOtherRoot($proposalId);
        }

        $deadline = $duration->deadlineFrom(CarbonImmutable::now());

        $proposal->approveAs($owner->actorId(), $consumed->configuration, ShareToken::generate(), $deadline);
        ShareGatewayOperation::create($consumed->configuration, GatewayOperationType::Open);
        $this->publishShare($owner, $proposal, $consumed, ShareAuditType::Approved);

        return $proposal->summary;
    }
}
