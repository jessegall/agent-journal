<?php

declare(strict_types=1);

namespace App\Processes\Dtos;

use App\Processes\Models\OutputAssessment;
use App\Processes\Models\ProcessRun;
use App\Processes\Models\SegmentRun;
use App\Shell\Models\RuleRevision;
use Spatie\LaravelData\Dto;

/**
 * A segment's output the EvidenceValidator found valid against its approved pair: only the validator issues it, and the
 * publisher still re-reads the stored assessment before it writes a receipt from it. Holding one is not authority.
 */
final class VerifiedOutput extends Dto
{
    /**
     * @internal issued by EvidenceValidator::verify only
     */
    public function __construct(
        public readonly ProcessRun $run,
        public readonly SegmentRun $segment,
        public readonly RuleRevision $declaration,
        public readonly OutputAssessment $result,
        public readonly string $manifestDigest,
    ) {}
}
