<?php

declare(strict_types=1);

namespace Domain\Profiles\Dtos;

use App\Deprecated\Sessions\Support\StartProfileKey;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Dto;

/**
 * @deprecated
 */
final class ShowProfileDraftPayload extends Dto
{
    public function __construct(
        #[Max(64)]
        public readonly StartProfileKey $profile,
    ) {}

}
