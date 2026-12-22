<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use App\Enums\Icon;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One way to add a plugin, such as from Git, with the page that does it.
 */
#[TypeScript]
final class PluginWayData extends JournalData
{
    public function __construct(
        public readonly string $label,
        public readonly Icon $icon,
        public readonly string $href,
        public readonly bool $isChosen,
    ) {}
}
