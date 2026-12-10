<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Resources;

use App\Engine\Drivers\Accounts\Enums\AccountProvider;
use Spatie\LaravelData\Data;

/**
 * An account as it is sent out.
 */
final class AccountResource extends Data
{
    public function __construct(
        public readonly string $id,
        public readonly AccountProvider $provider,
        public readonly string $label,
    ) {}
}
