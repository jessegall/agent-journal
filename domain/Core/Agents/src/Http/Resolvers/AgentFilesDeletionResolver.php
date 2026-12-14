<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Http\Resolvers;

use App\Engine\Projects\Commands\DeleteScratchVolume\DeleteScratchVolumeCommand;
use App\Engine\Projects\Dtos\FolderEntry;
use App\Engine\Projects\Dtos\ScratchFolder;
use App\Engine\Projects\Models\ScratchVolume;
use App\Engine\Projects\ScratchFolderReader;
use App\Http\Data\DeletionData;
use App\Http\Data\DeletionsData;
use App\Http\Data\PageActionData;
use App\Http\Data\ReaderLineData;
use App\Http\Data\ReaderSectionData;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Core\Agents\Http\Requests\AgentRequest;
use Illuminate\Support\Number;
use Override;
use PhpOption\Option;

/**
 * What would be lost with the files the agent keeps in its own folder.
 *
 * @implements PageResolver<DeletionsData>
 */
final readonly class AgentFilesDeletionResolver implements PageResolver
{
    /**
     * The digest sent for a folder Docker no longer holds, which nothing is compared with.
     */
    private const string NOTHING = 'nothing';

    public function __construct(private AgentRequest $request, private ScratchFolderReader $folders) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function resolve(): DeletionsData
    {
        $agent = $this->request->record();
        $scratch = ScratchVolume::query()->ofActorId($agent->actor_id)->option();

        $deletions = [];

        foreach ($scratch as $volume) {
            $deletions[] = $this->deletionOf($volume);
        }

        return DeletionsData::from(['deletions' => $deletions]);
    }

    /**
     * Every file and folder in it, and the Delete that agrees to lose exactly those.
     */
    private function deletionOf(ScratchVolume $scratch): DeletionData
    {
        $folder = $this->folders->folderOf($scratch->asResource());
        $title = __('agents.files_dialog.title');
        $line = $folder->filter(self::isInUse(...))->map(self::inUseLine(...))->getOrElse(__('agents.files_dialog.line'));

        $section = ReaderSectionData::from([
            'title' => __('agents.files_dialog.files'),
            'lines' => self::linesOf($folder),
        ]);

        $values = [
            'agreedDigest' => $folder->map(self::digestOf(...))->getOrElse(self::NOTHING),
            'notice' => __('agents.files_dialog.deleted'),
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
        return __('agents.files_dialog.in_use');
    }

    /**
     * One line per file or folder with its size; one that says it is empty when there is none.
     *
     * @param  Option<ScratchFolder>  $folder
     * @return list<ReaderLineData>
     */
    private static function linesOf(Option $folder): array
    {
        $lines = [];

        foreach ($folder as $found) {
            $lines = array_map(self::lineOf(...), $found->snapshot->entries);
        }

        if ($lines === []) {
            return [
                ReaderLineData::from(['text' => __('agents.files_dialog.empty')]),
            ];
        }

        return $lines;
    }

    /**
     * The entry's name and size.
     */
    private static function lineOf(FolderEntry $entry): ReaderLineData
    {
        return ReaderLineData::from(['text' => $entry->name, 'note' => Number::fileSize($entry->bytes)]);
    }

    /**
     * The digest of what the folder holds.
     */
    private static function digestOf(ScratchFolder $folder): string
    {
        return $folder->snapshot->digest;
    }
}
