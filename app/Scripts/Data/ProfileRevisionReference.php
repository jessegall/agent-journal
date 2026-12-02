<?php

declare(strict_types=1);

namespace App\Scripts\Data;

use App\Profiles\Data\ProfileKey;
use Spatie\LaravelData\Dto;

final class ProfileRevisionReference extends Dto
{
    public function __construct(public readonly ProfileKey $profile, public readonly int $revision) {}
}
