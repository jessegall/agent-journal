<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * How many findings share a rule, a folder or a change since the check, with the link that narrows the list to them, or
 * widens it again when it is.
 */
#[TypeScript]
final class PluginFindingCountData extends JournalData
{
    public function __construct(
        public readonly string $label,
        public readonly int $count,
        public readonly string $href,
        public readonly bool $isChosen,
    ) {}
}
