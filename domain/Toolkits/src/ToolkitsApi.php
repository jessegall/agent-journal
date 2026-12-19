<?php

declare(strict_types=1);

namespace Domain\Toolkits;

use App\Engine\Bus\CommandBus;
use App\Engine\Options\Option;
use Domain\Toolkits\Catalog\CatalogueEntrySource;
use Domain\Toolkits\Catalog\ToolkitManifestReader;
use Domain\Toolkits\Commands\RequestToolkitBuild\RequestToolkitBuildCommand;
use Domain\Toolkits\Contracts\Toolkits;
use Domain\Toolkits\Data\AddableToolkitsData;
use Domain\Toolkits\Data\EntryReferenceData;
use Domain\Toolkits\Data\ToolkitEditorData;
use Domain\Toolkits\Data\ToolkitManifestData;
use Domain\Toolkits\Dto\EntryTree;
use Domain\Toolkits\Dto\ImageBuild;
use Domain\Toolkits\Dto\ToolkitImage;
use Domain\Toolkits\Enums\EntryType;
use Domain\Toolkits\Models\ToolkitBuild;
use Domain\Toolkits\Models\ToolkitEntry;
use Domain\Toolkits\Support\EntryUsageReader;
use Override;

/**
 * The reads and writes of the toolkits for other domains.
 */
final readonly class ToolkitsApi implements Toolkits
{
    public function __construct(
        private CommandBus $commands,
        private ToolkitManifestReader $manifests,
        private CatalogueEntrySource $catalogue,
        private EntryUsageReader $usage,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function manifestOf(array $chosen): ToolkitManifestData
    {
        $found = ToolkitEntry::query()->available()->withKeys($chosen)->get();

        return $this->manifests->chosenManifestOf($chosen, $found);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function imagesOf(array $pins, array $appliedDigests = []): array
    {
        $references = array_map(self::referencesOf(...), $pins);
        $tree = $this->treeOf($references);
        $builds = self::newestBuildsOf($appliedDigests);
        $baseCommands = self::baseCommands();
        $images = [];

        foreach ($references as $key => $chosen) {
            $images[$key] = ToolkitImage::ofPins($chosen, $tree, $baseCommands, Option::fromArraysValue($builds, $key));
        }

        return $images;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function newestVersionsOf(array $keys): array
    {
        return ToolkitEntry::query()->available()->withKeys($keys)->pluck('version', 'key')->all();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function addableToolkits(): AddableToolkitsData
    {
        $toolkits = ToolkitEntry::query()->available()->forType(EntryType::Toolkit)->orderedByName()->get();

        return AddableToolkitsData::from([
            'title' => __('toolkits.chooser.title'),
            'newToolkit' => ToolkitEditorData::action(ToolkitEditorData::CREATE),
            'items' => $this->usage->itemsOf($toolkits->values()->all()),
        ]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function requestBuild(array $pins, string $providerKey): void
    {
        $this->commands->dispatch(new RequestToolkitBuildCommand($pins, $providerKey));
    }

    /**
     * The commands every image has, from the steps of the base.
     *
     * @return list<string>
     */
    private static function baseCommands(): array
    {
        $steps = ToolkitEntry::query()->available()->forType(EntryType::Step)->get();

        return CatalogueEntrySource::commandsOfBase($steps->values()->all());
    }

    /**
     * The toolkits the pins name, in their order.
     *
     * @param  list<string>  $pins
     * @return list<EntryReferenceData>
     */
    private static function referencesOf(array $pins): array
    {
        return array_values(EntryReferenceData::collect($pins));
    }

    /**
     * The toolkits of every list with everything they reach, read at once.
     *
     * @param  array<array-key, list<EntryReferenceData>>  $references
     * @return EntryTree
     */
    private function treeOf(array $references): EntryTree
    {
        $lists = array_values($references);

        return $this->catalogue->treeOfPins(array_merge(...$lists));
    }

    /**
     * The newest build of each digest that has one, under the digest's key.
     *
     * @template TKey of array-key
     *
     * @param  array<TKey, string>  $digests
     * @return array<TKey, ImageBuild>
     */
    private static function newestBuildsOf(array $digests): array
    {
        $builds = ToolkitBuild::query()
            ->forSelections(array_values($digests))
            ->newestPerSelection()
            ->get()
            ->keyBy('selection_digest')
            ->map(ImageBuild::fromBuild(...))
            ->all();

        $built = array_filter($digests, static fn (string $digest): bool => isset($builds[$digest]));

        return array_map(static fn (string $digest): ImageBuild => $builds[$digest], $built);
    }
}
