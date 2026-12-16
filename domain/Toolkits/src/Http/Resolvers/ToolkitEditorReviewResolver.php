<?php

declare(strict_types=1);

namespace Domain\Toolkits\Http\Resolvers;

use App\Http\Pages\Contracts\PageResolver;
use Domain\Toolkits\Catalog\CatalogEntrySource;
use Domain\Toolkits\Catalog\ToolkitDrafter;
use Domain\Toolkits\Data\EntryReferenceData;
use Domain\Toolkits\Data\ToolkitEditorReviewData;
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
        private CatalogEntrySource $catalog,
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
            'asked' => implode(' ', [$name, ...$pins]),
            'key' => $this->drafter->freeKeyFor($name),
            'definition' => $this->drafter->definitionOf($picks),
            'commands' => self::commandsOf($this->catalog->treeOfPins($picks), $pins),
        ];

        if ($name === '' || $picks === []) {
            return ToolkitEditorReviewData::from([...$values, 'problem' => '', 'preview' => '']);
        }

        try {
            $preview = $this->previewOf($name, $picks);
        } catch (ToolkitRefused $refused) {
            return ToolkitEditorReviewData::from([...$values, 'problem' => $refused->getMessage(), 'preview' => '']);
        }

        return ToolkitEditorReviewData::from([...$values, 'problem' => '', 'preview' => $preview]);
    }

    /**
     * The fingerprint of the new toolkit, or of the next version of the one the dialog edits.
     *
     * @param  string  $name
     * @param  list<EntryReferenceData>  $picks
     * @return string
     *
     * @throws ToolkitRefused
     */
    private function previewOf(string $name, array $picks): string
    {
        if (! $this->request->isEdit()) {
            return $this->drafter->creation($name, $picks)->preview;
        }

        $toolkit = $this->request->toolkit()->getOrThrow(ToolkitRefused::missing([], $name));

        return $this->drafter->change($toolkit, $toolkit->version, $name, $picks)->preview;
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
            $names = [
                ...$names,
                ...$tree->commandsUnder($entry),
            ];
        }

        return array_values(array_unique($names));
    }
}
