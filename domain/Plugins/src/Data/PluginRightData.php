<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use App\Enums\Icon;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One thing a release may do, with where it does it.
 */
#[TypeScript]
final class PluginRightData extends JournalData
{
    public function __construct(
        public readonly string $label,
        public readonly string $line,
        public readonly Icon $icon,
    ) {}
}
