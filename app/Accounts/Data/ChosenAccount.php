<?php

declare(strict_types=1);

namespace App\Accounts\Data;

use Spatie\LaravelData\Dto;

/**
 * The account the owner chose for one start and the sign-in revision they reviewed, in place of the saved default.
 */
final class ChosenAccount extends Dto
{
    public function __construct(
        public readonly string $accountId,
        public readonly int $reviewedSignIn,
    ) {}
}
