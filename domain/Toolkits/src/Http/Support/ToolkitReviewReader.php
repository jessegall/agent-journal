<?php

declare(strict_types=1);

namespace Domain\Toolkits\Http\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Toolkits\Catalogue\CatalogueEntrySource;
use Domain\Toolkits\Catalogue\EntryReviewer;
use Domain\Toolkits\Catalogue\ToolkitDrafter;
use Domain\Toolkits\Data\CreateToolkitEntryData;
use Domain\Toolkits\Data\EntryReferenceData;
use Domain\Toolkits\Data\ToolkitEditorReviewData;
use Domain\Toolkits\Data\UpdateToolkitEntryData;
use Domain\Toolkits\Dto\EntryTree;
use Domain\Toolkits\Enums\ToolkitEditorMode;
use Domain\Toolkits\Exceptions\ToolkitRefused;
use Domain\Toolkits\Http\Requests\ToolkitEditorRequest;
use Domain\Toolkits\Models\ToolkitEntry;

/**
 * Reviews a toolkit as it is filled in now.
 */
final readonly class ToolkitReviewReader
{
    public function __construct(
        private ToolkitEditorRequest $request,
        private ToolkitDrafter $drafter,
        private EntryReviewer $reviewer,
        private CatalogueEntrySource $catalogue,
    ) {}

    /**
     * The commands it gives, and why it cannot be saved or the fingerprint to save it with.
     *
     * @param  ToolkitEditorMode  $mode
     * @param  Option<ToolkitEntry>  $toolkit  the toolkit it copies or edits
     * @return ToolkitEditorReviewData
     */
    public function reviewOf(ToolkitEditorMode $mode, Option $toolkit = new None()): ToolkitEditorReviewData
    {
        $name = $this->request->named();
        $picks = $this->request->picks();
        $pins = array_map(static fn (EntryReferenceData $pick): string => $pick->pin(), $picks);
        $review = $this->unsavedReviewOf($name, $picks, $pins);

        if (Option::fromValue($name)->isEmpty() || $picks === []) {
            return $review;
        }

        return $this->withPreviewOf($review, $mode, $pins, $toolkit);
    }

    /**
     * The review with the fingerprint the toolkit is saved with, or with why it would be refused.
     *
     * @param  ToolkitEditorReviewData  $review
     * @param  ToolkitEditorMode  $mode
     * @param  list<string>  $pins
     * @param  Option<ToolkitEntry>  $toolkit
     * @return ToolkitEditorReviewData
     */
    private function withPreviewOf(
        ToolkitEditorReviewData $review,
        ToolkitEditorMode $mode,
        array $pins,
        Option $toolkit = new None(),
    ): ToolkitEditorReviewData {
        try {
            return $review->withPreview($this->previewOf($mode, $this->request->named(), $pins, $toolkit));
        } catch (ToolkitRefused $refused) {
            return $review->withProblem($refused->getMessage());
        }
    }

    /**
     * The name, the key and the commands of the toolkit as it is filled in now.
     *
     * @param  string  $name
     * @param  list<EntryReferenceData>  $picks
     * @param  list<string>  $pins
     * @return ToolkitEditorReviewData
     */
    private function unsavedReviewOf(string $name, array $picks, array $pins): ToolkitEditorReviewData
    {
        $commands = self::commandsOf($this->catalogue->treeOfPins($picks), $pins);
        $requested = implode(' ', [$name, ...$pins]);

        return ToolkitEditorReviewData::of($requested, $this->drafter->freeKeyFor($name), $commands);
    }

    /**
     * The fingerprint of the new toolkit, or of the next version of the one the dialog edits.
     *
     * @param  ToolkitEditorMode  $mode
     * @param  string  $name
     * @param  list<string>  $pins
     * @param  Option<ToolkitEntry>  $toolkit
     * @return string
     *
     * @throws ToolkitRefused
     */
    private function previewOf(ToolkitEditorMode $mode, string $name, array $pins, Option $toolkit = new None()): string
    {
        if ($mode->isNot(ToolkitEditorMode::Edit)) {
            $creation = CreateToolkitEntryData::new($name, $pins);

            return $this->reviewer->creation($this->drafter->creationOf($creation))->fingerprint;
        }

        $edited = $toolkit->getOrThrow(ToolkitRefused::missing([], $name))->asResource();
        $change = UpdateToolkitEntryData::new($edited->version, $pins, $name);

        return $this->reviewer->change($edited, $this->drafter->changeOf($edited, $change))->fingerprint;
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
