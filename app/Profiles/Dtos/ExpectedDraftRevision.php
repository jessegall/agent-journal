<?php

declare(strict_types=1);

namespace App\Profiles\Dtos;

use Spatie\LaravelData\Dto;
use App\Profiles\Data\ProfileKey;

final class ExpectedDraftRevision extends Dto
{
    public function __construct(public readonly ProfileKey $profile, public readonly int $revision) {}
}
