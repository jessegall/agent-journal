<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\Validation\Filled;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * The name an account shows under.
 */
final class UpdateAccountData extends JournalData
{
    public function __construct(
        #[Trimmed]
        #[Filled, Max(120)]
        public readonly string $label,
    ) {}
}
