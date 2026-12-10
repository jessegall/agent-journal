<?php

declare(strict_types=1);

namespace App\Agents\Dtos;

use Spatie\LaravelData\Dto;

/**
 * The account the owner chose for one start and the sign-in revision they reviewed, in place of the saved default.
 *
 * @deprecated
 */
final class SelectedAccount extends Dto
{
    public function __construct(
        public readonly string $accountId,
        public readonly int $reviewedSignIn,
    ) {}
}
