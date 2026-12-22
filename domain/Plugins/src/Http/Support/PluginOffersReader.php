<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Support;

use App\Engine\Options\None;
use App\Engine\Options\Some;
use Domain\Plugins\Data\PluginListEntryData;
use Domain\Plugins\Data\PluginOfferData;
use Domain\Plugins\Enums\PluginSourceType;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginRelease;
use Domain\Plugins\Support\PluginListReader;
use Domain\Plugins\Support\PluginPackage;
use Domain\Plugins\Support\ShippedPackages;
use Illuminate\Support\Collection;

/**
 * Reads the releases an owner can take to a review: the packages the journal ships, or the entries of a list. One the
 * journal holds already is marked so.
 */
final readonly class PluginOffersReader
{
    public function __construct(private ShippedPackages $packages, private PluginListReader $lists) {}

    /**
     * The packages the journal ships.
     *
     * @return list<PluginOfferData>
     */
    public function included(): array
    {
        $packages = $this->packages->all();
        $keys = array_map(static fn (PluginPackage $package): string => $package->key(), $packages);
        $held = self::heldReleases($keys);

        return array_map(static fn (PluginPackage $package): PluginOfferData => PluginOfferData::from([
            'name' => $package->name(),
            'line' => $package->version(),
            'isInstalled' => $held->contains("{$package->key()} {$package->version()}"),
            'source' => PluginSourceType::Shipped,
            'location' => $package->key(),
            'revision' => new None(),
            'commit' => new None(),
        ]), $packages);
    }

    /**
     * The entries of the list at the address.
     *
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
            'revision' => new Some($entry->revision),
            'commit' => new Some($entry->commit),
        ]), $entries);
    }

    /**
     * The approved releases of the plugins with the keys, each as its key and version.
     *
     * @param  list<string>  $keys
     * @return Collection<int, string>
     */
    private static function heldReleases(array $keys): Collection
    {
        return Plugin::query()
            ->whereIn('key', $keys)
            ->with('releases')
            ->get()
            ->toBase()
            ->flatMap(static fn (Plugin $plugin): Collection => $plugin->releases->toBase()
                ->filter(static fn (PluginRelease $release): bool => $release->isUsable())
                ->map(static fn (PluginRelease $release): string => "{$plugin->key} {$release->version}"));
    }
}
