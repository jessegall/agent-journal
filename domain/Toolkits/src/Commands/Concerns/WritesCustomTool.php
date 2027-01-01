<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\Concerns;

use App\Engine\Actors\Contracts\Actor;
use Domain\Toolkits\Catalogue\EntryReviewer;
use Domain\Toolkits\Catalogue\ToolkitDrafter;
use Domain\Toolkits\Data\CustomToolData;
use Domain\Toolkits\Exceptions\ToolkitRefused;
use Domain\Toolkits\Models\ToolkitEntry;
use Spatie\LaravelData\Optional;

/**
 * Saves a tool written by hand to the catalogue, as new entries or as the next revisions of the custom toolkit it
 * names.
 */
trait WritesCustomTool
{
    /**
     * Saves the step of the lines first, then the tool on it, then the toolkit of the tool, which it gives back.
     *
     * @param  Actor  $actor
     * @param  CustomToolData  $data
     * @param  ToolkitDrafter  $drafter
     * @param  EntryReviewer  $reviewer
     * @return ToolkitEntry
     *
     * @throws ToolkitRefused
     */
    private function writeTool(
        Actor $actor,
        CustomToolData $data,
        ToolkitDrafter $drafter,
        EntryReviewer $reviewer,
    ): ToolkitEntry {
        if ($data->toolkit instanceof Optional) {
            return $this->createTool($actor, $data, $drafter, $reviewer);
        }

        $saved = [];
        $revisions = [];
        $toolkit = $drafter->entryNamed($data->toolkit);

        foreach ($drafter->revisionsOfCustomTool($toolkit, $data) as $revision) {
            $entry = $drafter->entryNamed($revision->reference->key);

            $review = $reviewer->rewritten($revision, $revisions);

            $written = $review->writtenBy($actor);

            $entry->updateWith($written);

            $saved[] = $entry;

            $revisions[$revision->reference->pin()] = $revision;
        }

        return array_last($saved);
    }

    /**
     * Saves a new tool as new entries and gives back its toolkit.
     *
     * @param  Actor  $actor
     * @param  CustomToolData  $data
     * @param  ToolkitDrafter  $drafter
     * @param  EntryReviewer  $reviewer
     * @return ToolkitEntry
     *
     * @throws ToolkitRefused
     */
    private function createTool(
        Actor $actor,
        CustomToolData $data,
        ToolkitDrafter $drafter,
        EntryReviewer $reviewer,
    ): ToolkitEntry {
        $saved = [];
        $entries = [];

        foreach ($drafter->entriesOfCustomTool($data) as $entry) {
            $review = $reviewer->written($entry, $entries);

            $saved[] = ToolkitEntry::create($actor, $review);

            $entries[$entry->reference->pin()] = $entry;
        }

        return array_last($saved);
    }
}
