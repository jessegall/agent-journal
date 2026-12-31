<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Support;

use App\Engine\Options\None;
use App\Engine\Options\Some;
use Domain\Plugins\Data\PluginListEntryData;
use Domain\Plugins\Data\PluginListingData;
use Domain\Plugins\Data\PluginOfferData;
use Domain\Plugins\Data\PluginRefusalData;
use Domain\Plugins\Enums\PluginSourceType;
use Domain\Plugins\Exceptions\PluginRefused;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Support\IncludedPlugins;
use Domain\Plugins\Support\PluginListReader;
use Illuminate\Support\Collection;

/**
 * Reads the releases an owner can take to a review: the plugins the journal includes, or the entries of a list. One the
 * journal holds already is marked so.
 */
final readonly class PluginOffersReader
{
    public function __construct(private IncludedPlugins $included, private PluginListReader $lists) {}

    /**
     * The plugins the journal includes, or why its list was refused.
     */
    public function included(): PluginListingData
    {
        try {
            $entries = $this->included->entries();
        } catch (PluginRefused $refused) {
            $host = SourcePlace::hostOf($this->included->address);

            return PluginListingData::from([
                'offers' => [],
                'refusal' => PluginRefusalData::of($refused, new Some($host)),
            ]);
        }

        $keys = array_map(static fn (PluginListEntryData $entry): string => $entry->key, $entries);
        $held = self::heldReleases($keys);

        return PluginListingData::from([
            'offers' => array_map(static fn (PluginListEntryData $entry): PluginOfferData => PluginOfferData::from([
                'name' => $entry->key,
                'line' => $entry->version,
                'isInstalled' => $held->contains("{$entry->key} {$entry->version}"),
                'source' => PluginSourceType::Shipped,
                'location' => $entry->key,
            ]), $entries),
            'refusal' => new None(),
        ]);
    }

    /**
     * The entries of the list at the address.
     *
     * @param  string  $address
     * @return list<PluginOfferData>
     */
    public function listed(string $address): array
    {
        $entries = $this->lists->entriesOf($address);
        $keys = array_map(static fn (PluginListEntryData $entry): string => $entry->key, $entries);
        $held = self::heldReleases($keys);

        return array_map(static fn (PluginListEntryData $entry): PluginOfferData => PluginOfferData::from([
            'name' => $entry->key,
            'line' => $entry->version.' · '.SourcePlace::hostOf($entry->repository),
            'isInstalled' => $held->contains("{$entry->key} {$entry->version}"),
            'source' => PluginSourceType::Git,
            'location' => $entry->repository,
            'revision' => $entry->revision,
            'commit' => $entry->commit,
        ]), $entries);
    }

    /**
     * The approved releases of the plugins with the keys, each as its key and version.
     *
     * @param  list<string>  $keys
     * @return Collection<int, non-falsy-string>
     */
    private static function heldReleases(array $keys): Collection
    {
        $plugins = Plugin::query()->named(...$keys)->get()->toBase();

        return $plugins->flatMap(static fn (Plugin $plugin): Collection => $plugin->usableReleaseKeys());
    }
}
