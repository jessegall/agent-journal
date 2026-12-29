<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\ExtensionIcon;
use App\Engine\Data\JournalData;
use App\Engine\Data\PageComponentData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Enums\Icon;
use App\Http\Data\PageActionData;
use App\Http\Data\PageLinkData;
use App\Http\Data\ReaderStateData;
use App\Http\Enums\IconStatus;
use App\Http\Menus\Contracts\Contextual;
use App\Http\Menus\Data\MenuReferenceData;
use Domain\Chat\Enums\RecordCardStatus;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What the card of any record shows: what it is called, its title, its icon, its status with the badge that shows it,
 * the one value, the state its icon shows and the action on its line where it has them, and the address of its page. A
 * card with a part of its own under the title extends it and names the component that draws that part.
 */
#[TypeScript]
class RecordCardData extends JournalData implements Contextual
{
    /**
     * @param  string  $label
     * @param  string  $title
     * @param  Icon|ExtensionIcon  $icon
     * @param  ReaderStateData  $badge
     * @param  RecordCardStatus  $status
     * @param  string  $href
     * @param  PageComponentData|Optional  $body
     * @param  Option<MenuReferenceData>  $contextMenu
     * @param  RecordCardValueData|Optional  $value
     * @param  Option<IconStatus>  $iconStatus
     * @param  Option<PageActionData>  $action  what the viewer can do on the card's line, such as Stop
     * @param  bool  $isActionForWriters  whether only who may write in the chat can do that
     * @param  bool|Optional  $standsInChat  whether it is a bar in a chat, which docks only off the screen
     * @param  Option<string>  $authorActorId
     * @param  PageLinkData|Optional  $author
     */
    public function __construct(
        public readonly string $label,
        public readonly string $title,
        public readonly Icon|ExtensionIcon $icon,
        public readonly ReaderStateData $badge,
        public readonly RecordCardStatus $status,
        public readonly string $href,
        public readonly PageComponentData|Optional $body = new Optional(),
        public readonly Option $contextMenu = new None(),
        public readonly RecordCardValueData|Optional $value = new Optional(),
        public readonly Option $iconStatus = new None(),
        public readonly Option $action = new None(),
        public readonly bool|Optional $standsInChat = new Optional(),
        public readonly bool $isActionForWriters = false,
        #[Hidden]
        public readonly Option $authorActorId = new None(),
        public readonly PageLinkData|Optional $author = new Optional(),
    ) {}

    /**
     * The card with the mark of its record's menu.
     */
    public function withContextMenu(MenuReferenceData $menu): static
    {
        return clone ($this, ['contextMenu' => new Some($menu)]);
    }

    /**
     * The same card without a menu of its own, for a frame whose menu holds the record's already.
     */
    public function withoutContextMenu(): static
    {
        return clone ($this, ['contextMenu' => new None()]);
    }

    /**
     * The same card with the one value it shows beside its title.
     */
    public function withValue(RecordCardValueData $value): static
    {
        return clone ($this, ['value' => $value]);
    }

    /**
     * The same card with its icon showing the record's state.
     */
    public function withIconStatus(IconStatus $iconStatus): static
    {
        return clone ($this, ['iconStatus' => new Some($iconStatus)]);
    }

    /**
     * The same card with the action on its line; without one for none.
     *
     * @param  Option<PageActionData>  $action
     * @return static
     */
    public function withAction(Option $action): static
    {
        return clone ($this, ['action' => $action]);
    }

    /**
     * The same card with an action for who may write in the chat: it reaches every viewer at once, and the chat leaves it
     * out for who only reads along.
     *
     * @param  Option<PageActionData>  $action
     * @return static
     */
    public function withWritersAction(Option $action): static
    {
        return clone ($this, [
            'action' => $action,
            'isActionForWriters' => true,
        ]);
    }

    /**
     * The same card, opening the address.
     */
    public function withHref(string $href): static
    {
        return clone ($this, ['href' => $href]);
    }

    /**
     * The same card with a link to the agent who wrote the record.
     */
    public function withAuthor(PageLinkData $author): static
    {
        return clone ($this, ['author' => $author]);
    }
}
