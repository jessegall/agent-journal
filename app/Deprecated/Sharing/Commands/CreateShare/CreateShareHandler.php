<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Commands\CreateShare;

use App\Deprecated\Sharing\Commands\Support\GrantsShares;
use App\Deprecated\Sharing\Commands\Support\SharingCommandHandler;
use App\Deprecated\Sharing\Enums\GatewayOperationType;
use App\Deprecated\Sharing\Enums\ShareAuditType;
use App\Deprecated\Sharing\Models\Share;
use App\Deprecated\Sharing\Models\ShareGatewayOperation;
use App\Deprecated\Sharing\Support\Share\ShareDuration;
use App\Deprecated\Sharing\Support\Share\ShareGrant;
use App\Deprecated\Sharing\Support\Share\ShareRecordRegistry;
use App\Deprecated\Sharing\Support\Share\ShareToken;
use App\Deprecated\Sharing\Support\ShareSummary;
use App\Deprecated\Support\Reads\Contracts\ReadMeter;
use Carbon\CarbonImmutable;
use App\Deprecated\Sharing\Commands\CreateShare\CreateShareCommand;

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
