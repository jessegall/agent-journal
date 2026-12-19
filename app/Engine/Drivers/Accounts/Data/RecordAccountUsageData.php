<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Data;

use App\Engine\Data\CommandData;
use Spatie\LaravelData\Attributes\Validation\Min;

/**
 * The tokens one turn of an agent used on its account.
 */
final class RecordAccountUsageData extends CommandData
{
    public function __construct(
        #[Min(0)]
        public readonly int $usedTokens,
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(int $usedTokens): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
