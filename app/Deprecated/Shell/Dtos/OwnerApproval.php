<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Dtos;

use App\Deprecated\Shell\Data\ReaderApproval;
use Spatie\LaravelData\Dto;

/**
 * What a project owner approves with: the proposal revision and the active rule revision they reviewed, the reader and
 * proof for a test, check or build (one, or none for any other purpose), and their reason.
 *
 * @deprecated
 */
final class OwnerApproval extends Dto
{
    /**
     * @param  list<ReaderApproval>  $readers
     */
    public function __construct(
        public readonly int $expectedRevision,
        public readonly int $expectedActiveRevision,
        public readonly array $readers,
        public readonly string $reason,
    ) {}
}
