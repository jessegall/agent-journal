<?php

declare(strict_types=1);

namespace App\Values;

/**
 * What the user approves a sign-in with: the address of the provider's page, and a code to enter there when the
 * driver gives one.
 */
final readonly class SignInChallenge
{
    public function __construct(public string $address, public string|null $code) {}
}
