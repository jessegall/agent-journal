<?php

declare(strict_types=1);

namespace App\Sessions\Dtos;

use App\Access\Data\SessionAuthorization;
use App\Agents\Enums\ModelTier;
use App\Sessions\Data\ProfileBase;
use App\Sessions\Data\ProfileDriverDefaultSet;
use App\Sessions\Data\ProfileStartPolicy;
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
