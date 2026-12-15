<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\Validation\Min;

/**
 * The tokens one turn of an agent used on its account.
 */
final class RecordAccountUsageData extends JournalData
{
    public function __construct(
        #[Min(0)]
        public readonly int $usedTokens,
    ) {}
}
