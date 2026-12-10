<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\ListPage\Data;

use App\Engine\Pages\Enums\Icon;
use App\Deprecated\Http\Navigation\Layout\Data\RecordMenuTargetData;
use App\Deprecated\Http\Pages\ListPage\Enums\ItemMark;
use App\Deprecated\Http\Pages\Setups\SetupsPage;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One row of a list page: its key, its label, the line under it, where it opens, its icon and the state mark on the
 * icon. A page that draws its own rows extends it with what its row shows besides.
 *
 * @deprecated
 */
#[TypeScript]
class ListPageItemData extends Data
{
    public function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly string|null $line = null,
        public readonly string|null $href = null,
        public readonly Icon|null $icon = null,
        public readonly ItemMark|null $mark = null,
        public readonly string|null $markLabel = null,
        public readonly string|Optional $groupLabel = new Optional(),
        public readonly RecordMenuTargetData|Optional $contextMenu = new Optional(),
    ) {}

    /**
     * A row that opens its page: its key, its label, the line under it, its address and, when it has one, its icon.
     */
    public static function link(
        string $key,
        string $label,
        string|null $line,
        string $href,
        Icon|null $icon = null,
    ): self {
        return self::from(['key' => $key, 'label' => $label, 'line' => $line, 'href' => $href, 'icon' => $icon]);
    }

    /**
     * The row that opens Settings › Setups, a page of its own.
     */
    public static function setupsItem(): self
    {
        $href = route(SetupsPage::ROUTE, absolute: false);

        return self::from([
            'key' => 'setups',
            'label' => 'Setups',
            'line' => 'Welcome and feature setups',
            'href' => $href,
            'groupLabel' => 'This journal',
        ]);
    }

    public static function item(
        string $key,
        string $label,
        string|null $line,
        string $heading,
        string $href,
        string|null $mark = null,
    ): self {
        return self::from([
            'key' => $key,
            'label' => $label,
            'line' => $line,
            'href' => $href,
            'markLabel' => $mark,
            'groupLabel' => $heading,
        ]);
    }
}
