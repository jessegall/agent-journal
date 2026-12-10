<?php

declare(strict_types=1);

namespace App\Sharing\Commands\CreateShare;

use App\Sharing\Commands\Support\GrantsShares;
use App\Sharing\Commands\Support\SharingCommandHandler;
use App\Sharing\Enums\GatewayOperationType;
use App\Sharing\Enums\ShareAuditType;
use App\Sharing\Models\Share;
use App\Sharing\Models\ShareGatewayOperation;
use App\Sharing\Support\Share\ShareDuration;
use App\Sharing\Support\Share\ShareGrant;
use App\Sharing\Support\Share\ShareRecordRegistry;
use App\Sharing\Support\Share\ShareToken;
use App\Sharing\Support\ShareSummary;
use App\Support\Reads\Contracts\ReadMeter;
use Carbon\CarbonImmutable;

/**
 * @deprecated
 */
final readonly class CreateShareHandler extends SharingCommandHandler
{
    use GrantsShares;

    public function __construct(
        private ShareRecordRegistry $shareRecords,
        private ReadMeter $meter,
    ) {}

    public function handle(CreateShareCommand $command): ShareSummary
    {
        $owner = $command->actor();

        $duration = ShareDuration::of($command->minutesUntilExpiry);
        $consumed = $this->consumePreview($owner, $command->previewId, $command->previewDigest);

        $this->assertLiveSlotFree();

        $rootOwner = $this->shareRecords->ownerOf($consumed->root);
        $expiresAt = $duration->deadlineFrom(CarbonImmutable::now());
        $grant = new ShareGrant(
            $owner->actorId(),
            $consumed->configuration->id,
            $consumed->configuration->configuration_version,
            ShareToken::generate(),
        );
        $share = Share::create($consumed->root, $rootOwner, $expiresAt, $grant);

        ShareGatewayOperation::create($consumed->configuration, GatewayOperationType::Open);
        $this->publishShare($owner, $share, $consumed, ShareAuditType::Created);

        return $share->summary;
    }
}
