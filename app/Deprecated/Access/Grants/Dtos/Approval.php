<?php

declare(strict_types=1);

namespace App\Deprecated\Access\Grants\Dtos;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Support\Data\RecordIdentity;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Dto;

/**
 * Who approved what and when: the approver, the record the approval is about, and the moment it was given.
 *
 * @deprecated
 */
final class Approval extends Dto
{
    public function __construct(
        public readonly ActorReference $approver,
        public readonly RecordIdentity $subject,
        public readonly CarbonImmutable $approvedAt,
    ) {}
}
