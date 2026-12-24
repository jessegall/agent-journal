<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\Concerns;

use Domain\Toolkits\Catalog\EntryReviewer;
use Domain\Toolkits\Catalog\ToolkitDrafter;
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
     * @param  CustomToolData  $data
     * @param  ToolkitDrafter  $drafter
     * @param  EntryReviewer  $reviewer
     * @return ToolkitEntry
     *
     * @throws ToolkitRefused
     */
    private function writeTool(CustomToolData $data, ToolkitDrafter $drafter, EntryReviewer $reviewer): ToolkitEntry
    {
        if ($data->toolkit instanceof Optional) {
            return $this->createTool($data, $drafter, $reviewer);
        }

        $saved = [];
        $toolkit = $drafter->entryNamed($data->toolkit);

        foreach ($drafter->revisionsOfCustomTool($toolkit, $data) as $revision) {
            $entry = $drafter->entryNamed($revision->reference->key);

            $entry->updateWith($reviewer->rewritten($revision));

            $saved[] = $entry;
        }

        return array_last($saved);
    }

    /**
     * Saves a new tool as new entries and gives back its toolkit.
     *
     * @param  CustomToolData  $data
     * @param  ToolkitDrafter  $drafter
     * @param  EntryReviewer  $reviewer
     * @return ToolkitEntry
     *
     * @throws ToolkitRefused
     */
    private function createTool(CustomToolData $data, ToolkitDrafter $drafter, EntryReviewer $reviewer): ToolkitEntry
    {
        $saved = [];

        foreach ($drafter->entriesOfCustomTool($data) as $entry) {
            $saved[] = ToolkitEntry::create($reviewer->written($entry));
        }

        return array_last($saved);
    }
}
