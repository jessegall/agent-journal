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
use Domain\Chat\Http\Menus\ChangedFileMenu;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One file a chat's agent changed, as the File edits panel shows it: the run's recorded change, keyed by its id.
 */
#[TypeScript]
final class ChatFileEditData extends JournalData implements Contextual
{
    /**
     * @param  string  $key
     * @param  ChatFileChangeData  $change
     * @param  bool  $isLong
     * @param  int  $shownLines
     * @param  string  $showAllLabel
     * @param  string  $showFewerLabel
     * @param  Option<MenuReferenceData>  $contextMenu
     */
    public function __construct(
        public readonly string $key,
        public readonly ChatFileChangeData $change,
        public readonly bool $isLong,
        public readonly int $shownLines,
        public readonly string $showAllLabel,
        public readonly string $showFewerLabel,
        public readonly Option $contextMenu = new None(),
    ) {}

    /**
     * The edit a recorded file change shows as.
     *
     * @param  DriverRunFileChangeResource  $change
     * @return self
     */
    public static function fromDriverRunFileChangeResource(DriverRunFileChangeResource $change): self
    {
        return new self(
            $change->id,
            ChatFileChangeData::from($change),
            ChangedFileMenu::isLong($change),
            ChangedFileMenu::SHOWN_LINES,
            ChangedFileMenu::showAllLabel($change),
            ChangedFileMenu::showFewerLabel(),
        );
    }

    /**
     * The edit with the mark of its menu in the chat.
     */
    public function withContextMenu(MenuReferenceData $menu): self
    {
        return clone ($this, ['contextMenu' => new Some($menu)]);
    }
}
