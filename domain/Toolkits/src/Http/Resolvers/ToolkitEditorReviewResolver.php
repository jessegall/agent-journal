<?php

declare(strict_types=1);

namespace Domain\Toolkits\Http\Resolvers;

use App\Engine\Options\Option;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Toolkits\Catalog\CatalogueEntrySource;
use Domain\Toolkits\Catalog\EntryReviewer;
use Domain\Toolkits\Catalog\ToolkitDrafter;
use Domain\Toolkits\Data\CreateToolkitEntryData;
use Domain\Toolkits\Data\EntryReferenceData;
use Domain\Toolkits\Data\ToolkitEditorReviewData;
use Domain\Toolkits\Data\UpdateToolkitEntryData;
use Domain\Toolkits\Dto\EntryTree;
use Domain\Toolkits\Exceptions\ToolkitRefused;
use Domain\Toolkits\Http\Requests\ToolkitEditorRequest;
use Override;

/**
 * Reviews a toolkit as it is filled in now.
 *
 * @implements PageResolver<ToolkitEditorReviewData>
 */
final readonly class ToolkitEditorReviewResolver implements PageResolver
{
    public function __construct(
        private ToolkitEditorRequest $request,
        private ToolkitDrafter $drafter,
        private EntryReviewer $reviewer,
        private CatalogueEntrySource $catalogue,
    ) {}

    /**
     * The commands it gives, and why it cannot be saved or the fingerprint to save it with.
     */
    #[Override]
    public function resolve(): ToolkitEditorReviewData
    {
        $name = $this->request->named();
        $picks = $this->request->picks();
        $pins = array_map(static fn (EntryReferenceData $pick): string => $pick->pin(), $picks);

        $values = [
            'requested' => implode(' ', [$name, ...$pins]),
            'key' => $this->drafter->freeKeyFor($name),
            'commands' => self::commandsOf($this->catalogue->treeOfPins($picks), $pins),
        ];

        if (Option::fromValue($name)->isEmpty() || $picks === []) {
            return ToolkitEditorReviewData::from($values);
        }

        return $this->reviewed($values, $name, $pins);
    }

    /**
     * The review with the fingerprint the toolkit is saved with, or with why it would be refused.
     *
     * @param  array<string, mixed>  $values
     * @param  string  $name
     * @param  list<string>  $pins
     * @return ToolkitEditorReviewData
     */
    private function reviewed(array $values, string $name, array $pins): ToolkitEditorReviewData
    {
        try {
            $preview = $this->previewOf($name, $pins);

            return ToolkitEditorReviewData::from([
                ...$values,
                'preview' => $preview,
            ]);
        } catch (ToolkitRefused $refused) {
            return ToolkitEditorReviewData::from([
                ...$values,
                'problem' => $refused->getMessage(),
            ]);
        }
    }

    /**
     * The fingerprint of the new toolkit, or of the next version of the one the dialog edits.
     *
     * @param  string  $name
     * @param  list<string>  $pins
     * @return string
     *
     * @throws ToolkitRefused
     */
    private function previewOf(string $name, array $pins): string
    {
        if (! $this->request->isEdit()) {
            $creation = CreateToolkitEntryData::from([
                'name' => $name,
                'contents' => $pins,
            ]);

            return $this->reviewer->creation($this->drafter->creationOf($creation))->fingerprint;
        }

        $toolkit = $this->request->toolkit()->getOrThrow(ToolkitRefused::missing([], $name))->asResource();

        $change = UpdateToolkitEntryData::from([
            'version' => $toolkit->version,
            'name' => $name,
            'contents' => $pins,
        ]);

        return $this->reviewer->change($toolkit, $this->drafter->changeOf($toolkit, $change))->fingerprint;
    }

    /**
     * The commands the chosen toolkits and tools give, each once.
     *
     * @param  EntryTree  $tree
     * @param  list<string>  $pins
     * @return list<string>
     */
    private static function commandsOf(EntryTree $tree, array $pins): array
    {
        $names = [];

        foreach (array_intersect_key($tree->entries, array_flip($pins)) as $entry) {
            $names = [...$names, ...$tree->commandsUnder($entry)];
        }

        return array_values(array_unique($names));
    }
}
