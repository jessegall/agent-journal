<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Dtos;

use Spatie\LaravelData\Dto;

/**
 * What the user approves a sign-in with: the address of the provider's page, and a code to enter there when the
 * driver gives one.
 *
 * @deprecated
 */
final class SignInChallenge extends Dto
{
    public function __construct(public readonly string $address, public readonly string|null $code = null) {}
}
