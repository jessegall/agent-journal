<?php

declare(strict_types=1);

namespace Domain\Toolkits\Http\Resolvers;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Toolkits\Catalog\CatalogueEntrySource;
use Domain\Toolkits\Data\EntryReferenceData;
use Domain\Toolkits\Data\FrozenEntryData;
use Domain\Toolkits\Data\ToolkitEditorData;
use Domain\Toolkits\Data\ToolkitPickData;
use Domain\Toolkits\Dto\EntryTree;
use Domain\Toolkits\Enums\EntryType;
use Domain\Toolkits\Http\Requests\ToolkitEditorRequest;
use Domain\Toolkits\Models\ToolkitEntry;
use Domain\Toolkits\Support\ToolkitChoiceReader;
use Override;

/**
 * What the dialog of a new, a copied or an edited toolkit starts with.
 *
 * @implements PageResolver<ToolkitEditorData>
 */
final readonly class ToolkitEditorResolver implements PageResolver
{
    public function __construct(
        private ToolkitEditorRequest $request,
        private CatalogueEntrySource $catalogue,
        private ToolkitChoiceReader $uses,
    ) {}

    /**
     * The name and the contents of the toolkit it is about, and everything that can go in one.
     */
    #[Override]
    public function resolve(): ToolkitEditorData
    {
        return $this->request->toolkit()->map($this->filled(...))->getOrCall($this->blank(...));
    }

    /**
     * The dialog that edits the toolkit, or else the dialog of a new toolkit that starts as a copy of it.
     */
    private function filled(ToolkitEntry $toolkit): ToolkitEditorData
    {
        if ($this->request->isEdit()) {
            return $this->edited($toolkit);
        }

        return $this->copied($toolkit);
    }

    /**
     * The dialog of a new toolkit, with nothing in it.
     */
    private function blank(): ToolkitEditorData
    {
        return ToolkitEditorData::blank($this->picksBeside([]));
    }

    /**
     * The dialog of a new toolkit that starts as the one given; a copy no longer follows the journal.
     */
    private function copied(ToolkitEntry $toolkit): ToolkitEditorData
    {
        $held = $toolkit->frozen()->linkedPins();
        $name = __('toolkits.editor.copy_of', ['name' => $toolkit->name]);
        $note = new Some(__('toolkits.editor.copy_note'));

        return ToolkitEditorData::blank($this->picksBeside($held))
            ->startingWith($name, array_keys($held), $note);
    }

    /**
     * The dialog that changes the toolkit.
     */
    private function edited(ToolkitEntry $toolkit): ToolkitEditorData
    {
        $held = $toolkit->frozen()->linkedPins();
        $toolkitKey = new Some($toolkit->key);

        return ToolkitEditorData::blank($this->picksBeside($held, $toolkitKey))
            ->startingWith($toolkit->name, array_keys($held), $this->changeNoteOf($toolkit))
            ->changing($toolkit);
    }

    /**
     * That images keep the version they were saved with; none for a toolkit no image has.
     *
     * @param  ToolkitEntry  $toolkit
     * @return Option<string>
     */
    private function changeNoteOf(ToolkitEntry $toolkit): Option
    {
        if (! $this->uses->isInUse($toolkit->key)) {
            return new None();
        }

        return new Some(__('toolkits.editor.edit_note'));
    }

    /**
     * What the toolkit holds already, in the version it holds, then every other toolkit and tool that gives an image a
     * command the base lacks, the toolkits first.
     *
     * @param  array<string, EntryReferenceData>  $held  by pin
     * @param  Option<string>  $toolkitKey  the key of the toolkit itself, which cannot go in it; none for a new one
     * @return list<ToolkitPickData>
     */
    private function picksBeside(array $held, Option $toolkitKey = new None()): array
    {
        $heldKeys = array_map(static fn (EntryReferenceData $pin): string => $pin->key, array_values($held));

        $takenKeys = [
            ...$heldKeys,
            ...iterator_to_array($toolkitKey, false),
        ];

        $others = ToolkitEntry::query()
            ->available()
            ->forTypes([EntryType::Toolkit, EntryType::Tool])
            ->withoutKeys($takenKeys)
            ->orderedByName()
            ->get();

        $tree = $this->catalogue->treeOf($others->values()->all());
        $heldTree = $this->catalogue->treeOfPins(array_values($held));
        $picks = [];

        foreach (array_keys($held) as $pin) {
            $picks[] = self::pickOf($heldTree->entries[$pin], $heldTree);
        }

        foreach ([
            EntryType::Toolkit,
            EntryType::Tool,
        ] as $type) {
            foreach ($others->where('type', $type) as $entry) {
                if (! $tree->isInBase($entry->frozen())) {
                    $picks[] = self::pickOf($entry->frozen(), $tree);
                }
            }
        }

        return $picks;
    }

    /**
     * One entry as a row that can be ticked.
     */
    private static function pickOf(FrozenEntryData $entry, EntryTree $tree): ToolkitPickData
    {
        return ToolkitPickData::from([
            'pin' => $entry->reference->pin(),
            'name' => $entry->name,
            'type' => $entry->entryType()->label(),
            'source' => self::sourceOf($entry, $tree),
            'commands' => $tree->commandsUnder($entry),
            'isTool' => $entry->hasType(EntryType::Tool),
        ]);
    }

    /**
     * Where the entry comes from: the install step of a tool, or what a toolkit is.
     */
    private static function sourceOf(FrozenEntryData $entry, EntryTree $tree): string
    {
        if ($entry->hasType(EntryType::Tool)) {
            return $tree->stepNameOf($entry);
        }

        return $entry->entryType()->label();
    }
}
