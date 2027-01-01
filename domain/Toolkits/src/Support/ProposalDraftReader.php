<?php

declare(strict_types=1);

namespace Domain\Toolkits\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Toolkits\Catalogue\CatalogueEntrySource;
use Domain\Toolkits\Catalogue\EntryReviewer;
use Domain\Toolkits\Catalogue\ToolkitDigest;
use Domain\Toolkits\Catalogue\ToolkitDrafter;
use Domain\Toolkits\Data\CustomToolData;
use Domain\Toolkits\Data\EntryReferenceData;
use Domain\Toolkits\Dto\ImageProposalDraft;
use Domain\Toolkits\Exceptions\ToolkitRefused;
use Domain\Toolkits\Models\ToolkitImage;
use Domain\Toolkits\Resources\ToolkitImageProposalResource;
use Domain\Toolkits\Resources\ToolkitImageResource;
use Spatie\LaravelData\Optional;

/**
 * Reads what a proposed tool stands against: the image's toolkits with their versions, and the lines in use now.
 */
final readonly class ProposalDraftReader
{
    public function __construct(
        private ToolkitDrafter $drafter,
        private EntryReviewer $reviewer,
        private CatalogueEntrySource $catalogue,
    ) {}

    /**
     * The proposal of the tool for the image as both are now; refused for a tool the catalogue would not take.
     *
     * @param  ToolkitImageResource  $image
     * @param  CustomToolData  $tool
     * @param  string  $reason
     * @return ImageProposalDraft
     *
     * @throws ToolkitRefused
     */
    public function draftOf(ToolkitImageResource $image, CustomToolData $tool, string $reason): ImageProposalDraft
    {
        $this->reviewWithoutSaving($tool);

        $digest = $this->digestOf($image, $tool);

        $approvedLines = $this->approvedLinesOf($tool);

        return new ImageProposalDraft($image->id, $tool, $reason, $digest, approvedLines: $approvedLines);
    }

    /**
     * Whether the image and the toolkit are still as they were when the tool was proposed.
     */
    public function isCurrent(ToolkitImageProposalResource $proposal, ToolkitImageResource $image): bool
    {
        // Stored lines are approved for their text alone, whatever happens to the image.
        return $proposal->isStored || $this->digestOf($image, $this->toolOf($proposal)) === $proposal->digest;
    }

    /**
     * The proposed tool; refused once the image or the toolkit changed.
     *
     * @param  ToolkitImageProposalResource  $proposal
     * @param  ToolkitImageResource  $image
     * @return CustomToolData
     *
     * @throws ToolkitRefused
     */
    public function currentToolOf(ToolkitImageProposalResource $proposal, ToolkitImageResource $image): CustomToolData
    {
        if (! $this->isCurrent($proposal, $image)) {
            throw ToolkitRefused::proposalChanged();
        }

        return $this->toolOf($proposal);
    }

    /**
     * The tool as the proposal holds it.
     */
    private function toolOf(ToolkitImageProposalResource $proposal): CustomToolData
    {
        $toolkit = $proposal->toolkitKey->getOrElse(new Optional());

        return CustomToolData::new($proposal->name, $proposal->lines, $proposal->check, $toolkit);
    }

    /**
     * Refuses a tool the catalogue would not take.
     *
     * @param  CustomToolData  $tool
     * @return void
     *
     * @throws ToolkitRefused
     */
    private function reviewWithoutSaving(CustomToolData $tool): void
    {
        $saved = [];

        foreach ($tool->toolkitKey() as $key) {
            $toolkit = $this->drafter->entryNamed($key);

            foreach ($this->drafter->revisionsOfCustomTool($toolkit, $tool) as $revision) {
                $this->reviewer->rewritten($revision, $saved);

                $saved[$revision->reference->pin()] = $revision;
            }

            return;
        }

        foreach ($this->drafter->entriesOfCustomTool($tool) as $entry) {
            $this->reviewer->written($entry, $saved);

            $saved[$entry->reference->pin()] = $entry;
        }
    }

    /**
     * The names of the images the proposed tool is on once it is approved.
     *
     * @param  ToolkitImageProposalResource  $proposal
     * @return list<string>
     */
    public function imageNamesOf(ToolkitImageProposalResource $proposal): array
    {
        $ids = $this->imageIdsOf($proposal->imageId, $this->toolOf($proposal));

        return ToolkitImage::query()->whereKey($ids)->orderBy('name')->pluck('name')->values()->all();
    }

    /**
     * The image the tool is proposed for and every other one that takes the newest version of its toolkit.
     *
     * @param  string  $imageId
     * @param  CustomToolData  $tool
     * @return list<string>
     */
    private function imageIdsOf(string $imageId, CustomToolData $tool): array
    {
        $ids = [$imageId];

        foreach ($tool->toolkitKey() as $key) {
            $ids = [...$ids, ...ToolkitImage::query()->usingKey($key)->pluck('id')->all()];
        }

        $ids = array_values(array_unique($ids));

        sort($ids);

        return $ids;
    }

    /**
     * The digest of the whole recipe: every toolkit of the image with its version, the tool, and every image it is on.
     */
    private function digestOf(ToolkitImageResource $image, CustomToolData $tool): string
    {
        $pins = array_map(
            static fn (EntryReferenceData $reference): string => $reference->pin(),
            $this->drafter->referencesOf($image->toolkits),
        );

        $versions = $tool->toolkitKey()
            ->map(fn (string $key): int => $this->drafter->entryNamed($key)->version)
            ->getOrElse(0);

        return ToolkitDigest::of([
            'images' => $this->imageIdsOf($image->id, $tool),
            'toolkits' => $pins,
            'toolkit' => [...$tool->toolkitKey()],
            'version' => $versions,
            'name' => $tool->name,
            'lines' => $tool->lines,
            'check' => $tool->check,
        ]);
    }

    /**
     * The lines of the tool's version in use; none for a new tool.
     *
     * @param  CustomToolData  $tool
     * @return Option<string>
     */
    private function approvedLinesOf(CustomToolData $tool): Option
    {
        foreach ($tool->toolkitKey() as $key) {
            $toolkit = $this->drafter->entryNamed($key);
            $tree = $this->catalogue->treeOf([$toolkit]);
            $custom = $tree->customToolOf($toolkit->frozen())->getOrThrow(ToolkitRefused::notCustomTool());

            return new Some($tree->stepOf($custom)->stepLines());
        }

        return new None();
    }
}
