<?php

declare(strict_types=1);

namespace App\Http\AppContext;

use App\Engine\Data\JournalData;
use App\Engine\Settings\Enums\CodeTheme;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The installation a page belongs to: its name, its version with the label that names it, the host it runs on,
 * whether it is hosted or in development, and the theme its code has.
 */
#[TypeScript]
final class InstallationData extends JournalData
{
    public function __construct(
        public readonly string $name,
        public readonly string $version,
        public readonly string $versionLabel,
        public readonly string $host,
        public readonly bool $isHosted,
        public readonly bool $isDevelopment,
        public readonly CodeTheme $codeTheme,
    ) {}
}
