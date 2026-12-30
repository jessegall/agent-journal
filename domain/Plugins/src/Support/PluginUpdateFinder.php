<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Plugins\Data\StagePluginReleaseData;
use Domain\Plugins\Dto\PluginVersion;
use Domain\Plugins\Enums\PluginSourceType;

/**
 * Selects the newest eligible release of a plugin from its original source.
 */
final readonly class PluginUpdateFinder
{
    public function __construct(private GitPackageFetcher $git, private ShippedPackages $shipped) {}

    /**
     * The version label, precedence and pinned source of the newest eligible release.
     *
     * @param  StagePluginReleaseData  $source
     * @param  bool  $allowsPreReleases
     * @return Option<array{string, PluginVersion, StagePluginReleaseData}>
     */
    public function latestOf(StagePluginReleaseData $source, bool $allowsPreReleases): Option
    {
        if ($source->source->is(PluginSourceType::Shipped)) {
            $package = $this->shipped->packageOf($source->location);
            $label = $package->manifest->version;

            return self::eligible($label, $allowsPreReleases)
                ->map(static fn (PluginVersion $version): array => [$label, $version, $source]);
        }

        $latest = new None();

        foreach ($this->git->tagsOf($source->location) as $ref => $commit) {
            $label = substr($ref, strlen('refs/tags/'));

            foreach (self::eligible($label, $allowsPreReleases) as $version) {
                $isOlder = $latest->filter(static fn (array $candidate): bool => $version->compare($candidate[1]) <= 0);

                if ($isOlder->isDefined()) {
                    continue;
                }

                $pinned = StagePluginReleaseData::new(PluginSourceType::Git, $source->location, $ref, $commit);
                $latest = new Some([$label, $version, $pinned]);
            }
        }

        return $latest;
    }

    /**
     * The release version if its tag is eligible for the plugin's current release.
     *
     * @param  string  $label
     * @param  bool  $allowsPreReleases
     * @return Option<PluginVersion>
     */
    private static function eligible(string $label, bool $allowsPreReleases): Option
    {
        return PluginVersion::read($label)
            ->filter(static fn (PluginVersion $version): bool => $allowsPreReleases || ! $version->isPreRelease());
    }
}
