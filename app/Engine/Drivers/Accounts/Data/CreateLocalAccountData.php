<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Data;

use App\Engine\Drivers\Accounts\Enums\AccountProvider;
use Spatie\LaravelData\Data;

/**
 * What a local account is made with: the program the user's own machine runs.
 */
final class CreateLocalAccountData extends Data
{
    public function __construct(
        public readonly AccountProvider $provider,
    ) {}
}
