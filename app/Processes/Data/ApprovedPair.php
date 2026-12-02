<?php

declare(strict_types=1);

namespace App\Processes\Data;

use App\CommandRules\Models\RuleRevision;
use App\Processes\Declarations\VerificationContract;
use App\Processes\Models\ReaderRevision;
use Spatie\LaravelData\Dto;

/**
 * The active approved declaration of an operation with its verification contract and the proven reader it was
 * approved with.
 */
final class ApprovedPair extends Dto
{
    public function __construct(
        public readonly RuleRevision $declaration,
        public readonly VerificationContract $contract,
        public readonly ReaderRevision $reader,
    ) {}
}
