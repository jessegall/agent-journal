<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Dtos;

use App\Deprecated\Access\Data\SessionAuthorization;
use App\Agents\Enums\ModelTier;
use App\Deprecated\Sessions\Data\ProfileDriverDefaultSet;
use App\Deprecated\Sessions\Data\ProfileStartPolicy;
use Spatie\LaravelData\Dto;

/**
 * @deprecated
 */
final class ProfileContent extends Dto
{
    public function __construct(
        public readonly string $instructions,
        public readonly ModelTier $preferredTier,
        public readonly ProfileStartPolicy $start,
        public readonly SessionAuthorization $authorization,
        public readonly ProfileDriverDefaultSet $driverDefaults = new ProfileDriverDefaultSet(),
    ) {}
}
