<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Setups\Data;

use App\Deprecated\Drivers\DriverKey;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A driver the setup's account step offers to sign in to, as a card: the driver, its name and whose account it takes.
 *
 * @deprecated
 */
#[TypeScript]
final class SetupDriverChoiceData extends Data
{
    public function __construct(
        public readonly DriverKey $driver,
        public readonly string $title,
        public readonly string $line,
    ) {}
}
