<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Dtos;

use App\Deprecated\Processes\Declarations\Data\VerificationContract;
use App\Deprecated\Processes\Models\ReaderRevision;
use App\Deprecated\Shell\Models\RuleRevision;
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
