<?php

declare(strict_types=1);

namespace Domain\Scripts\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * The value a store of a script gets, by the name it is kept as.
 */
final class SetScriptStoreValueData extends JournalData
{
    public function __construct(
        #[Max(120)]
        public readonly string $name,
        public readonly StoreValueData $value,
    ) {}
}
