<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Sessions\Resources\DriverRunFileChangeResource;
use Domain\Chat\Data\ChatEditedFileData;
use Domain\Chat\Data\ChatFileEditData;
use Domain\Chat\Data\ChatFileEditDetailsData;
use Illuminate\Support\Collection;

/**
 * A chat's recorded changes, grouped by the file that contains them.
 */
final readonly class ChatFileChanges
{
    /**
     * @var Collection<int, Collection<int, DriverRunFileChangeResource>>
     */
    private Collection $files;

    /**
     * @param  list<DriverRunFileChangeResource>  $changes
     */
    public function __construct(array $changes)
    {
        $this->files = new Collection($changes)->groupBy(self::rowOf(...))->values();
    }

    /**
     * The row a change belongs to: its file, apart for each Git command that brought it in.
     */
    private static function rowOf(DriverRunFileChangeResource $change): string
    {
        return $change->gitMoveCall->getOrElse('').'|'.$change->path;
    }

    /**
     * The file rows in order of their most recent edit.
     *
     * @return list<ChatEditedFileData>
     */
    public function rows(): array
    {
        return $this->files->map(ChatEditedFileData::fromChanges(...))->values()->all();
    }

    /**
     * The recorded edits of the requested files that are still present in this view.
     *
     * @param  list<string>  $keys
     * @return list<ChatFileEditDetailsData>
     */
    public function details(array $keys): array
    {
        $details = [];

        foreach ($this->files as $changes) {
            $newest = $changes->firstOrFail();

            if (! in_array($newest->id, $keys, true)) {
                continue;
            }

            $edits = array_values(ChatFileEditData::collect($changes->all()));

            $details[] = ChatFileEditDetailsData::from([
                'path' => $newest->path,
                'editKey' => $newest->id,
                'edits' => $edits,
            ]);
        }

        return $details;
    }
}
