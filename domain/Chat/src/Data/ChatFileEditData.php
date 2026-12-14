<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\Contextual;
use App\Engine\Data\JournalData;
use App\Engine\Sessions\Resources\DriverRunFileChangeResource;
use Domain\Chat\Http\Menus\ChangedFileMenu;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One file a chat's agent changed, as the File edits panel shows it: the run's recorded change, keyed by its id.
 */
#[TypeScript]
final class ChatFileEditData extends JournalData implements Contextual
{
    public function __construct(
        public readonly string $key,
        public readonly DriverRunFileChangeResource $change,
        public readonly bool $isLong,
        public readonly int $shownLines,
        public readonly string $showAllLabel,
        public readonly string $showFewerLabel,
        public readonly string|null $contextMenu = null,
    ) {}

    /**
     * The edit a recorded file change shows as.
     *
     * @param  DriverRunFileChangeResource  $change
     * @return self
     */
    public static function fromDriverRunFileChangeResource(DriverRunFileChangeResource $change): self
    {
        $isLong = ChangedFileMenu::isLong($change);
        $showAllLabel = ChangedFileMenu::showAllLabel($change);

        return new self(
            $change->id,
            $change,
            $isLong,
            ChangedFileMenu::SHOWN_LINES,
            $showAllLabel,
            ChangedFileMenu::showFewerLabel(),
        );
    }

    /**
     * The edit with the mark of its menu in the chat.
     */
    public function withContextMenu(string $mark): self
    {
        return clone ($this, ['contextMenu' => $mark]);
    }
}
