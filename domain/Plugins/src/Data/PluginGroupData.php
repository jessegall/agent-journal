<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One group of the list of plugins, such as those that need the owner.
 */
#[TypeScript]
final class PluginGroupData extends JournalData
{
    /**
     * @param  string  $label
     * @param  list<PluginRowData>  $plugins
     */
    public function __construct(
        public readonly string $label,
        #[DataCollectionOf(PluginRowData::class)]
        public readonly array $plugins,
    ) {}

    /**
     * The group of the rows under the label.
     *
     * @param  string  $label
     * @param  Collection<int, PluginRowData>  $rows
     * @return self
     */
    public static function of(string $label, Collection $rows): self
    {
        return self::from([
            'label' => $label,
            'plugins' => $rows->values()->all(),
        ]);
    }
}
