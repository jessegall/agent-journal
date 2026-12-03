<?php

declare(strict_types=1);

namespace App\Profiles\Dtos;

use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Dto;
use App\Profiles\Data\ProfileKey;

final class ShowProfileDraftPayload extends Dto
{
    public function __construct(
        #[Max(64)]
        public readonly string $profile,
    ) {}

    public function profileKey(): ProfileKey
    {
        return ProfileKey::fromString($this->profile);
    }
}
