<?php

declare(strict_types=1);

namespace Domain\Profiles\Dtos;

use App\Deprecated\Sessions\Support\StartProfileKey;
use Spatie\LaravelData\Dto;

/**
 * @deprecated
 */
final class ExpectedDraftRevision extends Dto
{
    public function __construct(public readonly StartProfileKey $profile, public readonly int $revision) {}
}
