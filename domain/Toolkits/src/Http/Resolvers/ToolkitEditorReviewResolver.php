<?php

declare(strict_types=1);

namespace Domain\Toolkits\Http\Resolvers;

use App\Http\Pages\Contracts\PageResolver;
use Domain\Toolkits\CatalogEntrySource;
use Domain\Toolkits\Data\CreateToolkitEntryData;
use Domain\Toolkits\Data\EntryDefinitionData;
use Domain\Toolkits\Data\EntryReferenceData;
use Domain\Toolkits\Data\ToolkitEditorReviewData;
use Domain\Toolkits\Data\UpdateToolkitEntryData;
use Domain\Toolkits\Dto\EntryTree;
use Domain\Toolkits\EntryReviewer;
use Domain\Toolkits\Enums\EntryType;
use Domain\Toolkits\Exceptions\ToolkitRefused;
use Domain\Toolkits\Http\Requests\ToolkitEditorRequest;
use Illuminate\Support\Str;
use Override;

/**
 * Reviews a toolkit as it is filled in now.
 *
 * @implements PageResolver<ToolkitEditorReviewData>
 */
final readonly class ToolkitEditorReviewResolver implements PageResolver
{
    private const int KEY_LENGTH = 60;

    public function __construct(private ToolkitEditorRequest $request, private EntryReviewer $reviewer) {}

    /**
     * The commands it gives, and why it cannot be saved or the fingerprint to save it with.
     */
    #[Override]
    public function resolve(): ToolkitEditorReviewData
    {
        $name = $this->request->named();
        $picks = $this->request->picks();
        $tree = new CatalogEntrySource()->treeOfPins($picks);
        $pins = array_map(static fn (EntryReferenceData $pick): string => $pick->pin(), $picks);
        $key = self::freeKeyFor($name);
        $definition = self::definitionOf($tree, $picks);
        $values = [
            'asked' => implode(' ', [$name, ...$pins]),
            'key' => $key,
            'definition' => $definition,
            'commands' => self::commandsOf($tree, $pins),
        ];

        if ($name === '' || $picks === []) {
            return ToolkitEditorReviewData::from([...$values, 'problem' => '', 'preview' => '']);
        }

        try {
            $preview = $this->previewOf($key, $name, $definition);
        } catch (ToolkitRefused $refused) {
            return ToolkitEditorReviewData::from([...$values, 'problem' => $refused->getMessage(), 'preview' => '']);
        }

        return ToolkitEditorReviewData::from([...$values, 'problem' => '', 'preview' => $preview]);
    }

    /**
     * The fingerprint of the new toolkit, or of the next version of the one the dialog edits.
     *
     * @throws ToolkitRefused
     */
    private function previewOf(string $key, string $name, EntryDefinitionData $definition): string
    {
        if (! $this->request->isEdit()) {
            $creation = CreateToolkitEntryData::from([
                'key' => $key,
                'name' => $name,
                'definition' => $definition,
                'preview' => '',
            ]);

            return $this->reviewer->creation($creation)->fingerprint;
        }

        $toolkit = $this->request->toolkit()->getOrThrow(ToolkitRefused::missing([], $key));
        $change = UpdateToolkitEntryData::from([
            'version' => $toolkit->version,
            'name' => $name,
            'definition' => $definition,
            'preview' => '',
        ]);

        return $this->reviewer->change($toolkit->asResource(), $change)->fingerprint;
    }

    /**
     * The chosen toolkits and tools as the definition of a toolkit.
     *
     * @param  EntryTree  $tree
     * @param  list<EntryReferenceData>  $picks
     * @return EntryDefinitionData
     */
    private static function definitionOf(EntryTree $tree, array $picks): EntryDefinitionData
    {
        $tools = [];
        $includes = [];

        foreach ($picks as $pick) {
            $isTool = isset($tree->entries[$pick->pin()]) && $tree->entries[$pick->pin()]->hasType(EntryType::Tool);

            if ($isTool) {
                $tools[] = $pick->toArray();
            } else {
                $includes[] = $pick->toArray();
            }
        }

        return EntryDefinitionData::from([
            'type' => EntryType::Toolkit->value,
            'value' => [
                'tools' => $tools,
                'includes' => $includes,
            ],
        ]);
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

    /**
     * A key made of the name that no entry has yet, with a number behind it when the plain one is taken.
     */
    private static function freeKeyFor(string $name): string
    {
        $slug = Str::slug(Str::limit($name, self::KEY_LENGTH, ''));
        $plain = preg_match('/^[a-z]/', $slug) === 1 ? $slug : "toolkit-{$slug}";
        $source = new CatalogEntrySource();
        $key = rtrim($plain, '-');
        $number = 2;

        while ($source->isKeyTaken($key)) {
            $key = "{$plain}-{$number}";
            $number++;
        }

        return $key;
    }
}
