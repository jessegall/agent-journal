<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Accounts\Data;

use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The account new starts of the chosen account's driver run on: the default, or with none chosen the first signed-in
 * one.
 *
 * @deprecated
 */
#[TypeScript]
final class StartAccountData extends Data
{
    public function __construct(
        #[Ulid]
        public readonly string|null $startAccountId,
        public readonly string|null $startAccountLabel,
        public readonly bool $hasStartDefault,
    ) {}
}
