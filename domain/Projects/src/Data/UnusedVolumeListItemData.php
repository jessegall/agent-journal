<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Enums\Icon;
use App\Http\Data\ListPageItemData;
use App\Http\Data\PageActionData;
use App\Http\Dialogs\AgentFilesDialog;
use Domain\Projects\Models\UnusedVolume;

/**
 * A volume in the list of unused files.
 */
final class UnusedVolumeListItemData extends ListPageItemData
{
    /**
     * @param  string  $key
     * @param  string  $label
     * @param  Option<string>  $line
     * @param  Option<string>  $href
     * @param  list<PageActionData>  $actions
     * @param  string  $rawName  the name the volume has in Docker
     */
    public function __construct(
        string $key,
        string $label,
        Option $line,
        Option $href,
        array $actions,
        public readonly string $rawName,
    ) {
        parent::__construct(
            key: $key,
            label: $label,
            line: $line,
            icon: Icon::File,
            href: $href,
            actions: $actions,
        );
    }

    /**
     * The volume with the reason it needs a look and the day it was made.
     */
    public static function fromUnusedVolume(UnusedVolume $volume): self
    {
        $line = __('projects.unknown_volume.line', [
            'fault' => $volume->fault->label(),
            'made_on' => substr($volume->made_at, 0, 10),
        ]);

        $href = $volume->project_id->map(route('projects.show', ?))
            ->getOrElse(route('projects.unused-files'));

        $actions = [];

        foreach ($volume->scratch_volume_id as $scratchVolumeId) {
            $actions[] = AgentFilesDialog::openActionOf($scratchVolumeId);
        }

        return new self(
            $volume->id,
            $volume->label(),
            new Some($line),
            new Some($href),
            $actions,
            $volume->name,
        );
    }
}
