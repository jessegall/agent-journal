<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Projects\Commands\DeleteScratchVolume\DeleteScratchVolumeCommand;
use App\Engine\Projects\Dto\ScratchFolder;
use App\Engine\Projects\Models\ScratchVolume;
use App\Engine\Projects\ScratchFolderReader;
use App\Http\Data\DeletionData;
use App\Http\Data\PageActionData;
use App\Http\Data\ReaderLineData;
use App\Http\Data\ReaderSectionData;
use Override;

/**
 * Reads what would be lost with the files an agent keeps in its own folder, also after the agent is deleted.
 */
final readonly class AgentFilesDeletionReader implements Contracts\AgentFilesDeletionReader
{
    /**
     * The digest sent for a folder Docker no longer holds, which nothing is compared with.
     */
    private const string NOTHING = 'nothing';

    public function __construct(private ScratchFolderReader $folders) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function deletionOf(ScratchVolume $scratch): DeletionData
    {
        $folder = $this->folders->folderOf($scratch->asResource());
        $title = __('core.agent_files_dialog.title');
        $line = $folder->filter(self::isInUse(...))->map(self::inUseLine(...))->getOrElse(__('core.agent_files_dialog.line'));

        $section = ReaderSectionData::from([
            'title' => __('core.agent_files_dialog.files'),
            'lines' => self::linesOf($folder),
        ]);

        $values = [
            'agreedDigest' => $folder->map(self::digestOf(...))->getOrElse(self::NOTHING),
            'notice' => __('core.agent_files_dialog.deleted'),
        ];

        $label = __('core.page_action.delete');
        $delete = PageActionData::ofCommand($label, DeleteScratchVolumeCommand::class, $scratch->id, $values);

        return DeletionData::of($scratch->id, $title, $line, [$section], $delete);
    }

    /**
     * Whether a container still uses the folder.
     */
    private static function isInUse(ScratchFolder $folder): bool
    {
        return $folder->isInUse;
    }

    /**
     * That the agent still works, so nothing can be deleted yet.
     */
    private static function inUseLine(): string
    {
        return __('core.agent_files_dialog.in_use');
    }

    /**
     * One line per file or folder with its size; one that says it is empty when there is none.
     *
     * @param  Option<ScratchFolder>  $folder
     * @return list<ReaderLineData>
     */
    private static function linesOf(Option $folder = new None()): array
    {
        $lines = [];

        foreach ($folder as $found) {
            $lines = array_values(ReaderLineData::collect($found->snapshot->entries));
        }

        if ($lines === []) {
            return [
                ReaderLineData::from(['text' => __('core.agent_files_dialog.empty')]),
            ];
        }

        return $lines;
    }

    /**
     * The digest of what the folder holds.
     */
    private static function digestOf(ScratchFolder $folder): string
    {
        return $folder->snapshot->digest;
    }
}
