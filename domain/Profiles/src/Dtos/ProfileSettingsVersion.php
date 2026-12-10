<?php

declare(strict_types=1);

namespace Domain\Profiles\Dtos;

use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Dto;

/**
 * @deprecated
 */
final class ProfileSettingsVersion extends Dto
{
    public function __construct(
        #[Min(0)]
        public readonly int $settingsVersion,
        #[Min(1)]
        public readonly int $activeRevision,
    ) {}
}
