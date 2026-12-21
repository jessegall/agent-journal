<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Resources\DriverRunFileChangeResource;
use App\Http\Menus\Contracts\Contextual;
use App\Http\Menus\Data\MenuReferenceData;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A changed file with its total lines added and removed and the edits that were recorded for it.
 */
#[TypeScript]
final class ChatEditedFileData extends JournalData implements Contextual
{
    /**
     * @param  string  $path
     * @param  int  $added
     * @param  int  $removed
     * @param  non-empty-list<ChatFileEditData>  $edits  the newest first
     * @param  Option<MenuReferenceData>  $contextMenu
     */
    public function __construct(
        public readonly string $path,
        public readonly int $added,
        public readonly int $removed,
        #[DataCollectionOf(ChatFileEditData::class)]
        public readonly array $edits,
        public readonly Option $contextMenu = new None(),
    ) {}

    /**
     * The changes of one file together.
     *
     * @param  Collection<int, DriverRunFileChangeResource>  $changes
     * @return self
     */
    public static function fromChanges(Collection $changes): self
    {
        return new self(
            $changes->firstOrFail()->path,
            (int) $changes->sum('added'),
            (int) $changes->sum('removed'),
            array_values(ChatFileEditData::collect($changes->all())),
        );
    }

    /**
     * Groups the edits by file in order of their most recent change.
     *
     * @param  list<DriverRunFileChangeResource>  $changes
     * @return list<self>
     */
    public static function grouped(array $changes): array
    {
        $files = new Collection($changes)->groupBy('path')->values()->all();

        return array_values(self::collect($files));
    }

    /**
     * The file with its menu in the chat.
     */
    public function withContextMenu(MenuReferenceData $menu): self
    {
        return clone ($this, ['contextMenu' => new Some($menu)]);
    }
}
