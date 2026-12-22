<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Why a change to a plugin was refused, as the page shows it in place: a few words, what they are about, and whether it
 * only warns that something changed meanwhile.
 */
#[TypeScript]
final class PluginRefusalData extends JournalData
{
    public function __construct(
        public readonly string $title,
        public readonly string $detail,
        public readonly bool $isWarning,
    ) {}
}
