<?php

declare(strict_types=1);

namespace Domain\Profiles\Data;

use App\Deprecated\Drivers\DriverKey;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * @deprecated
 */
#[TypeScript]
final class ProfileDriverPreference extends Data
{
    public function __construct(public readonly DriverKey|null $driver = null) {}
}
