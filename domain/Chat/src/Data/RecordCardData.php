<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Enums\Icon;
use App\Http\Data\PageComponentData;
use App\Http\Data\ReaderStateData;
use App\Http\Enums\IconMark;
use App\Http\Menus\Contracts\Contextual;
use App\Http\Menus\Data\MenuReferenceData;
use Domain\Chat\Enums\RecordCardStatus;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What the card of any record shows: what it is called, its title, its icon, its status with the badge that shows it,
 * the one value and the mark on its icon where it has them, and the address of its page. A
 * card with a part of its own under the title extends it and names the component that draws that part.
 */
#[TypeScript]
class RecordCardData extends JournalData implements Contextual
{
    /**
     * @param  string  $label
     * @param  string  $title
     * @param  Icon  $icon
     * @param  ReaderStateData  $badge
     * @param  RecordCardStatus  $status
     * @param  string  $href
     * @param  PageComponentData|Optional  $body
     * @param  Option<MenuReferenceData>  $contextMenu
     * @param  RecordCardValueData|Optional  $value
     * @param  Option<IconMark>  $mark
     */
    public function __construct(
        public readonly string $label,
        public readonly string $title,
        public readonly Icon $icon,
        public readonly ReaderStateData $badge,
        public readonly RecordCardStatus $status,
        public readonly string $href,
        public readonly PageComponentData|Optional $body = new Optional(),
        public readonly Option $contextMenu = new None(),
        public readonly RecordCardValueData|Optional $value = new Optional(),
        public readonly Option $mark = new None(),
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
     * The same card with its record's state as a mark on its icon.
     */
    public function withMark(IconMark $mark): static
    {
        return clone ($this, ['mark' => new Some($mark)]);
    }

    /**
     * The same card, opening the address.
     */
    public function withHref(string $href): static
    {
        return clone ($this, ['href' => $href]);
    }
}
