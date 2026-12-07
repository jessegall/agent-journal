<?php

declare(strict_types=1);

namespace Domain\Profiles\Dtos;

use App\Profiles\ProfileKey;
use Spatie\LaravelData\Dto;

final class ExpectedDraftRevision extends Dto
{
    public function __construct(public readonly ProfileKey $profile, public readonly int $revision) {}
}
