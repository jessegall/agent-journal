<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Data;

use App\Deprecated\Sessions\Support\StartProfileKey;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use App\Deprecated\Sessions\Data\ProfileDriverDefaultSet;

/**
 * A profile an agent can be started on, as a page or an agent sees it: its key, name and what it does, and the driver
 * defaults its current revision starts with when they are known.
 *
 * @deprecated
 */
#[TypeScript]
final class StartableProfileData extends Data
{
    public function __construct(
        public readonly StartProfileKey $key,
        public readonly string $label,
        public readonly string $description,
        public readonly ProfileDriverDefaultSet|Optional $driverDefaults = new Optional(),
    ) {}
}
