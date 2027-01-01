<?php

declare(strict_types=1);

namespace Domain\Toolkits\Catalogue;

use Domain\Toolkits\Data\ToolkitManifestData;
use Domain\Toolkits\Models\ToolkitEntry;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Database\Eloquent\Collection;

/**
 * Resolves chosen toolkits to the frozen manifest of everything they reach, with its digest.
 */
#[Scoped]
final readonly class ToolkitManifestReader
{
    public function __construct(
        private ToolkitDrafter $drafter,
        private ToolkitResolver $resolver,
        private CatalogueEntrySource $catalogue,
    ) {}

    /**
     * The manifest of a new choice: toolkits named by key, at their newest version, or by pin, among those not archived.
     *
     * @param  list<string>  $chosen
     * @param  Collection<int, ToolkitEntry>  $found  the entries of the keys among those chosen
     * @return ToolkitManifestData
     */
    public function chosenManifestOf(array $chosen, Collection $found): ToolkitManifestData
    {
        $references = $this->drafter->referencesAmong($chosen, $found);

        return $this->resolver->resolve($references, $this->catalogue->entries(...));
    }

    /**
     * The manifest of a saved choice: the toolkits of the pins as they were, archived ones too.
     *
     * @param  list<string>  $pins
     * @return ToolkitManifestData
     */
    public function manifestOf(array $pins): ToolkitManifestData
    {
        $references = $this->drafter->referencesOf($pins);

        return $this->resolver->resolve($references, $this->catalogue->keptEntries(...));
    }
}
