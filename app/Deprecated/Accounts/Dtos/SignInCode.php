<?php

declare(strict_types=1);

namespace App\Deprecated\Accounts\Dtos;

use App\Deprecated\Bus\Support\Validation\ValidationOnRead;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Required;
use Spatie\LaravelData\Dto;

/**
 * The code the owner typed for a sign-in: room for the longest key or token a secret method takes, with the spaces a
 * paste brings; the attempt's method decides the exact limit.
 *
 * @deprecated
 */
#[ValidationOnRead]
final class SignInCode extends Dto
{
    public function __construct(
        #[Required, Max(4200)]
        public readonly string $code,
    ) {}
}
