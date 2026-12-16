<?php

declare(strict_types=1);

namespace Domain\Toolkits\Data;

use App\Engine\Data\JournalData;
use Domain\Toolkits\Enums\BuildStatus;
use PhpOption\Option;

/**
 * How an attempt ended: its status, the tools withheld from starts because a check of theirs failed, the image it made
 * and the digest of its whole proof.
 */
final class AttemptOutcomeData extends JournalData
{
    /**
     * @param  BuildStatus  $status
     * @param  list<string>  $withheldTools
     * @param  Option<string>  $imageDigest
     * @param  Option<string>  $proofDigest
     */
    public function __construct(
        public readonly BuildStatus $status,
        public readonly array $withheldTools,
        public readonly Option $imageDigest,
        public readonly Option $proofDigest,
    ) {}

    /**
     * Whether new starts may use the attempt's image.
     */
    public function isUsable(): bool
    {
        return $this->status->isOneOf(BuildStatus::Ready, BuildStatus::Partial);
    }
}
