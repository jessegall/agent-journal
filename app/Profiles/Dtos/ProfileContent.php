<?php

declare(strict_types=1);

namespace App\Profiles\Dtos;

use App\Access\Data\SessionAuthorization;
use App\Profiles\Data\ProfileBase;
use App\Profiles\Data\ProfileDriverDefaultSet;
use App\Profiles\Data\ProfileStartPolicy;
use App\Profiles\Enums\ModelTier;
use Spatie\LaravelData\Dto;

final class ProfileContent extends Dto
{
    public function __construct(
        public readonly ProfileBase $base,
        public readonly string $instructions,
        public readonly ModelTier $preferredTier,
        public readonly ProfileStartPolicy $start,
        public readonly SessionAuthorization $authorization,
        public readonly ProfileDriverDefaultSet $driverDefaults = new ProfileDriverDefaultSet(),
    ) {}
}
