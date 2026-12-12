<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Data;

use App\Engine\Data\JournalData;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;

/**
 * A provider login that becomes an account: its folder's id, its provider, a label and the secret the user pasted, a
 * Claude setup token or a Codex API key.
 */
final class CreateAccountData extends JournalData
{
    public function __construct(
        public readonly AccountProvider $provider,
        #[Max(120)]
        public readonly string $label,
        #[Min(1), Max(4000)]
        public readonly string $secret,
    ) {}
}
