<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Dtos;

use Spatie\LaravelData\Dto;

/**
 * What a sign-in method's card says, in its driver's own words: its title, how it works, what pays for it and, for a
 * token or key, where to get one.
 *
 * @deprecated
 */
final class SignInCard extends Dto
{
    public const string POLL_SENDS_A_REQUEST = ' Checking it may send one small request with it.';

    public function __construct(
        public readonly string $title,
        public readonly string $description,
        public readonly string $billingNote,
        public readonly string|null $secretSource = null,
    ) {}
}
