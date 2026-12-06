<?php

declare(strict_types=1);

namespace App\Profiles\Dtos;

use App\Profiles\ProfileKey;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Dto;

final class ShowProfileDraftPayload extends Dto
{
    public function __construct(
        #[Max(64)]
        public readonly ProfileKey $profile,
    ) {}

}
