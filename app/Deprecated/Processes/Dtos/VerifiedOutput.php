<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Dtos;

use App\Deprecated\Processes\Models\OutputAssessment;
use App\Deprecated\Processes\Models\ProcessRun;
use App\Deprecated\Processes\Models\SegmentRun;
use App\Deprecated\Shell\Models\RuleRevision;
use Spatie\LaravelData\Dto;

/**
 * A segment's output whose stored assessment is valid and whose run evidence the EvidenceValidator holds good: the
 * receipt of the result is written from it.
 *
 * @deprecated
 */
final class VerifiedOutput extends Dto
{
    public function __construct(
        public readonly ProcessRun $run,
        public readonly SegmentRun $segment,
        public readonly RuleRevision $declaration,
        public readonly OutputAssessment $result,
        public readonly string $manifestDigest,
    ) {}

    /**
     * The verified output of a valid assessment, read from its segment, run and rule revision.
     */
    public static function ofAssessment(OutputAssessment $result): self
    {
        $segment = $result->segmentRun;
        $digests = json_encode($segment->manifestDigests(), JSON_THROW_ON_ERROR);
        $manifest = hash('sha256', $digests);

        return new self($segment->run, $segment, $result->ruleRevision, $result, $manifest);
    }

    /**
     * The digest of the exit policy of the rule revision the output was assessed under.
     */
    public function exitPolicyDigest(): string
    {
        $contracts = $this->declaration->payload->contracts;
        $exits = $contracts === [] ? [] : $contracts[0]->exits;

        return hash('sha256', json_encode($exits, JSON_THROW_ON_ERROR));
    }
}
