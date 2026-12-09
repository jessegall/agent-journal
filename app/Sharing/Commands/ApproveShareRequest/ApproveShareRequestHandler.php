<?php

declare(strict_types=1);

namespace App\Sharing\Commands\ApproveShareRequest;

use App\Resolvers\Sharing\ShareResolver;
use App\Sharing\Commands\Support\GrantsShares;
use App\Sharing\Commands\Support\SharingCommandHandler;
use App\Sharing\Enums\GatewayOperationType;
use App\Sharing\Enums\ShareAuditType;
use App\Sharing\Exceptions\ShareProposalUnavailable;
use App\Sharing\Models\Share;
use App\Sharing\Models\ShareGatewayOperation;
use App\Sharing\Support\Share\ShareDuration;
use App\Sharing\Support\Share\ShareRecordRegistry;
use App\Sharing\Support\Share\ShareToken;
use App\Sharing\Support\ShareSummary;
use App\Support\Reads\Contracts\ReadMeter;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use Carbon\CarbonImmutable;

final readonly class ApproveShareRequestHandler extends SharingCommandHandler
{
    use GrantsShares;

    /**
     * @param  ShareResolver<Share>  $share
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock]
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

        $proposal = $this->share->resolve();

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
