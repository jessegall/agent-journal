<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One group of the list of plugins, such as those that need the owner.
 */
#[TypeScript]
final class PluginGroupData extends JournalData
{
    /**
     * @param  list<PluginRowData>  $plugins
     */
    public function __construct(
        public readonly string $label,
        #[DataCollectionOf(PluginRowData::class)]
        public readonly array $plugins,
    ) {}
}
