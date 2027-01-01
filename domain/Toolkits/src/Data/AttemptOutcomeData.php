<?php

declare(strict_types=1);

namespace Domain\Toolkits\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Toolkits\Enums\BuildStatus;

/**
 * How an attempt ended: its status, the tools refused for starts because their check failed, the image it made
 * and the digest of its whole proof.
 */
final class AttemptOutcomeData extends JournalData
{
    /**
     * @param  BuildStatus  $status
     * @param  list<string>  $refusedTools
     * @param  Option<string>  $imageDigest
     * @param  Option<string>  $proofDigest
     * @param  Option<string>  $sealDigest
     * @param  Option<string>  $sealPaths
     */
    public function __construct(
        public readonly BuildStatus $status,
        public readonly array $refusedTools,
        public readonly Option $imageDigest,
        public readonly Option $proofDigest,
        public readonly Option $sealDigest = new None(),
        public readonly Option $sealPaths = new None(),
    ) {}

    /**
     * Whether new starts may use the attempt's image.
     */
    public function isUsable(): bool
    {
        return $this->status->isOneOf(BuildStatus::Ready, BuildStatus::Partial);
    }
}
