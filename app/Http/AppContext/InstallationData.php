<?php

declare(strict_types=1);

namespace App\Http\AppContext;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The installation a page belongs to: its name and version, the host it runs on, and whether it is hosted or in
 * development.
 */
#[TypeScript]
final class InstallationData extends Data
{
    public function __construct(
        public readonly string $name,
        public readonly string $version,
        public readonly string $host,
        public readonly bool $isHosted,
        public readonly bool $isDevelopment,
    ) {}
}
