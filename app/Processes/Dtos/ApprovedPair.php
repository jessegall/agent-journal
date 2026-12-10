<?php

declare(strict_types=1);

namespace App\Processes\Dtos;

use App\Processes\Declarations\Data\VerificationContract;
use App\Processes\Models\ReaderRevision;
use App\Shell\Models\RuleRevision;
use Spatie\LaravelData\Dto;

/**
 * The active approved declaration of an operation with its verification contract and the proven reader it was
 * approved with.
 *
 * @deprecated
 */
final class ApprovedPair extends Dto
{
    public function __construct(
        public readonly RuleRevision $declaration,
        public readonly VerificationContract $contract,
        public readonly ReaderRevision $reader,
    ) {}
}
