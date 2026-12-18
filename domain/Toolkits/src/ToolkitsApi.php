<?php

declare(strict_types=1);

namespace Domain\Toolkits;

use App\Engine\Bus\CommandBus;
use App\Engine\Domains\Contracts\DomainApi;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Toolkits\Catalog\CatalogueEntrySource;
use Domain\Toolkits\Catalog\ToolkitManifestReader;
use Domain\Toolkits\Commands\CatalogueCommand;
use Domain\Toolkits\Commands\RequestToolkitBuild\RequestToolkitBuildCommand;
use Domain\Toolkits\Data\AddableToolkitsData;
use Domain\Toolkits\Data\EntryReferenceData;
use Domain\Toolkits\Data\ToolkitEditorData;
use Domain\Toolkits\Data\ToolkitManifestData;
use Domain\Toolkits\Dto\ToolkitImage;
use Domain\Toolkits\Enums\EntryType;
use Domain\Toolkits\Models\ToolkitBuild;
use Domain\Toolkits\Models\ToolkitEntry;
use Domain\Toolkits\Resources\ToolkitBuildResource;
use Domain\Toolkits\Resources\ToolkitEntryResource;
use Domain\Toolkits\Support\EntryUsageReader;

/**
 * The reads and writes of the Toolkits domain.
 */
final readonly class ToolkitsApi implements DomainApi
{
    /**
     * The name of the lock every change to the catalogue, and every Save of toolkits chosen from it, runs under.
     */
    public const string CATALOGUE_LOCK = CatalogueCommand::LOCK;

    public function __construct(
        private CommandBus $commands,
        private ToolkitManifestReader $manifests,
        private CatalogueEntrySource $catalogue,
        private EntryUsageReader $usage,
    ) {}

    /**
     * The catalogue entry, while it is not archived.
     *
     * @param  string  $id
     * @return Option<ToolkitEntryResource>
     */
    public function find(string $id): Option
    {
        return ToolkitEntry::query()
            ->available()
            ->whereKey($id)
            ->option()
            ->map(static fn (ToolkitEntry $entry): ToolkitEntryResource => $entry->asResource());
    }

    /**
     * The frozen manifest of a new choice of toolkits, each named by key or as key@version, among those not archived.
     *
     * @param  list<string>  $chosen
     * @return ToolkitManifestData
     */
    public function chosenManifestOf(array $chosen): ToolkitManifestData
    {
        $found = ToolkitEntry::query()->available()->withKeys($chosen)->get();

        return $this->manifests->chosenManifestOf($chosen, $found);
    }

    /**
     * The image of the toolkits of the pins, in their order, with the newest build of the applied digest when one is given.
     *
     * @param  list<string>  $pins
     * @param  Option<string>  $appliedDigest
     * @return ToolkitImage
     */
    public function imageOf(array $pins, Option $appliedDigest = new None()): ToolkitImage
    {
        $appliedDigests = $appliedDigest->map(static fn (string $digest): array => [$digest])->getOrElse([]);

        return $this->imagesOf([$pins], $appliedDigests)[0];
    }

    /**
     * The image of each list of pins, under the list's key, with the newest build of the applied digest under that key.
     *
     * @template TKey of array-key
     *
     * @param  array<TKey, list<string>>  $pins
     * @param  array<TKey, string>  $appliedDigests
     * @return array<TKey, ToolkitImage>
     */
    public function imagesOf(array $pins, array $appliedDigests): array
    {
        $references = array_map(
            static fn (array $chosen): array => array_map(EntryReferenceData::ofPin(...), $chosen),
            $pins,
        );

        $tree = $this->catalogue->treeOfPins(array_merge(...array_values($references)));
        $digests = array_values($appliedDigests);
        $builds = ToolkitBuild::query()->forSelections($digests)->newestPerSelection()->get()->keyBy('selection_digest');
        $images = [];

        foreach ($references as $key => $chosen) {
            $build = Option::fromArraysValue($appliedDigests, $key)
                ->flatMap(static fn (string $digest): Option => Option::fromValue($builds->get($digest)));

            $images[$key] = ToolkitImage::ofPins($chosen, $tree, $build);
        }

        return $images;
    }

    /**
     * The commands every image has, from the steps of the base.
     *
     * @return list<string>
     */
    public function baseCommands(): array
    {
        $steps = ToolkitEntry::query()->available()->forType(EntryType::Step)->get();

        return CatalogueEntrySource::commandsOfBase($steps->values()->all());
    }

    /**
     * The toolkits that can be added to an image, by name, with how many images use each.
     */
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
     * The newest version of each of the keys not archived, by key.
     *
     * @param  list<string>  $keys
     * @return array<string, int>
     */
    public function headsOf(array $keys): array
    {
        return ToolkitEntry::query()->available()->withKeys($keys)->pluck('version', 'key')->all();
    }

    /**
     * Makes or finds the build of the toolkits for the provider's target, and queues a new one.
     *
     * @param  list<string>  $pins
     * @param  string  $providerKey
     * @return Option<ToolkitBuildResource>
     */
    public function requestBuild(array $pins, string $providerKey): Option
    {
        return $this->commands->dispatch(new RequestToolkitBuildCommand($pins, $providerKey));
    }

    /**
     * The newest build of the toolkits with the digest, on any target.
     *
     * @param  string  $selectionDigest
     * @return Option<ToolkitBuildResource>
     */
    public function newestBuildOf(string $selectionDigest): Option
    {
        return ToolkitBuild::query()
            ->forSelection($selectionDigest)
            ->newestFirst()
            ->option()
            ->map(static fn (ToolkitBuild $build): ToolkitBuildResource => $build->asResource());
    }

    /**
     * The build that made an image, found by the digest of its attempt's proof.
     *
     * @param  string  $proofDigest
     * @return Option<ToolkitBuildResource>
     */
    public function buildOfProof(string $proofDigest): Option
    {
        return ToolkitBuild::query()
            ->withProof($proofDigest)
            ->option()
            ->map(static fn (ToolkitBuild $build): ToolkitBuildResource => $build->asResource());
    }
}
