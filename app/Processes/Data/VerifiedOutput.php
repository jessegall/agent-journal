<?php

declare(strict_types=1);

namespace App\Processes\Data;

use App\CommandRules\Models\RuleRevision;
use App\Processes\Models\OutputAssessment;
use App\Processes\Models\PartRun;
use App\Processes\Models\ProcessRun;
use Spatie\LaravelData\Dto;

/**
 * A part's output the EvidenceValidator found valid against its approved pair: only the validator issues it, and the
 * publisher still re-reads the stored assessment before it writes a receipt from it. Holding one is not authority.
 */
final class VerifiedOutput extends Dto
{
    /**
     * @internal issued by EvidenceValidator::verify only
     */
    public function __construct(
        public readonly ProcessRun $run,
        public readonly PartRun $part,
        public readonly RuleRevision $declaration,
        public readonly OutputAssessment $result,
        public readonly string $manifestDigest,
    ) {}
}
