<?php

declare(strict_types=1);

namespace App\Http\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The installation every page names: its display name, the version the sidebar shows (a release tag on main, else the
 * short commit hash), and whether a host on the machine itself can run a new agent.
 *
 * @deprecated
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
        public readonly ProjectConnectionText $projectConnection,
    ) {}
}
