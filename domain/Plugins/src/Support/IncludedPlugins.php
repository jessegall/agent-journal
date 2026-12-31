<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use App\Engine\Options\Option;
use Domain\Plugins\Data\PluginListEntryData;
use Illuminate\Container\Attributes\Config;

/**
 * The plugins the journal includes: those its list at a public address names, each at one exact commit.
 */
final readonly class IncludedPlugins
{
    public function __construct(
        private PluginListReader $lists,
        #[Config('plugins.included_list')]
        public string $address,
    ) {}

    /**
     * The entries of the list; refused when it cannot be read.
     *
     * @return list<PluginListEntryData>
     */
    public function entries(): array
    {
        return $this->lists->entriesOf($this->address);
    }

    /**
     * The entry of the plugin with the key; none when the list names no such plugin.
     *
     * @param  string  $key
     * @return Option<PluginListEntryData>
     */
    public function entryOf(string $key): Option
    {
        return Option::fromValue(array_find(
            $this->entries(),
            static fn (PluginListEntryData $entry): bool => $entry->key === $key,
        ));
    }
}
