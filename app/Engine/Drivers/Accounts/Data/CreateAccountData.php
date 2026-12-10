<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Data;

use App\Engine\Drivers\Accounts\Enums\AccountProvider;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;

/**
 * A login folder that becomes an account: its id, its provider and a label.
 */
final class CreateAccountData extends Data
{
    public function __construct(
        #[Ulid]
        public readonly string $folderId,
        public readonly AccountProvider $provider,
        #[Max(120)]
        public readonly string $label,
    ) {}
}
