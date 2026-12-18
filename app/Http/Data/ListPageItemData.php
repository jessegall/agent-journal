<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\Contextual;
use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Enums\Icon;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One item of a list page: its key, its label, the line under it, the address it opens, its icon, the mark beside it,
 * such as busy or done, whether its record offers actions in a context menu, the actions drawn on the item itself, and
 * a bar of how much of something it uses, such as an agent's context.
 */
#[TypeScript]
class ListPageItemData extends JournalData implements Contextual
{
    /**
     * @param  string  $key
     * @param  string  $label
     * @param  string|null  $line
     * @param  Icon  $icon
     * @param  string|null  $mark
     * @param  string|null  $markLabel
     * @param  string|null  $contextMenu
     * @param  list<PageActionData>  $actions
     * @param  UsageData|Optional  $usageBar
     * @param  Option<string>  $href
     */
    public function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly string|null $line,
        public readonly Icon $icon,
        public readonly string|null $mark = null,
        public readonly string|null $markLabel = null,
        public readonly string|null $contextMenu = null,
        #[DataCollectionOf(PageActionData::class)]
        public readonly array $actions = [],
        public readonly UsageData|Optional $usageBar = new Optional(),
        public readonly Option $href = new None(),
    ) {}

    /**
     * An item with its key, label, icon and address, and no line yet.
     */
    public static function of(string $key, string $label, Icon $icon, string $href): static
    {
        return static::from(['key' => $key, 'label' => $label, 'line' => null, 'href' => $href, 'icon' => $icon]);
    }

    /**
     * An item with its key, label and icon that opens no page, such as a row of a terminal screen, and no line yet.
     */
    public static function withoutAddress(string $key, string $label, Icon $icon): static
    {
        return static::from(['key' => $key, 'label' => $label, 'line' => null, 'icon' => $icon]);
    }

    /**
     * An item with its key, label and icon, opening the page of the route for its key, and no line yet.
     */
    public static function atRoute(string $key, string $label, Icon $icon, string $route): static
    {
        $href = route($route, $key);

        return static::of($key, $label, $icon, $href);
    }

    /**
     * The item opening its record beside the list as it is now, with its filter, search and page.
     */
    public function besideList(string $listState): static
    {
        $hrefBesideList = $this->href->map(static fn (string $href): string => "{$href}?{$listState}");

        if (Option::fromValue($listState)->isEmpty()) {
            return $this;
        }

        return clone ($this, ['href' => $hrefBesideList]);
    }

    /**
     * The item with a line under its label.
     */
    public function withLine(string $line): static
    {
        return clone ($this, ['line' => $line]);
    }

    /**
     * The item with a mark on its icon, such as busy for an unread notification, and the word that reads it.
     */
    public function withMark(string $mark, string $label): static
    {
        return clone ($this, ['mark' => $mark, 'markLabel' => $label]);
    }

    /**
     * The item with a mark on its icon and no word that reads it, such as a state a screen fills in.
     */
    public function withMarkOnly(string $mark): static
    {
        return clone ($this, ['mark' => $mark]);
    }

    /**
     * The item with the actions shown on it, such as a restore.
     *
     * @param  list<PageActionData>  $actions
     * @return static
     */
    public function withActions(array $actions): static
    {
        return clone ($this, ['actions' => $actions]);
    }

    /**
     * The item with a bar of how much of something it uses, such as how full its agent's context is.
     */
    public function withUsageBar(UsageData $usageBar): static
    {
        return clone ($this, ['usageBar' => $usageBar]);
    }

    /**
     * The item with the mark of its menu; none for a record no menu opens on.
     */
    public function withContextMenu(string|null $mark = null): static
    {
        return clone ($this, ['contextMenu' => $mark]);
    }
}
