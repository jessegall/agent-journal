<?php

declare(strict_types=1);

namespace App\Accounts\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One account as the Accounts page lists it: its name and its driver's name.
 */
#[TypeScript]
final class AccountItemData extends Data
{
    public function __construct(
        public readonly string $id,
        public readonly string $label,
        public readonly string $driver,
    ) {}
}
