<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A folder a list of the plugin's page can get, with how many files it gives or takes away.
 */
#[TypeScript]
final class PluginFolderOfferData extends JournalData
{
    public function __construct(
        public readonly string $pattern,
        public readonly int $count,
        public readonly bool $isListed,
    ) {}
}
