<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Sections;

use App\Engine\Data\JournalData;
use App\Http\Data\ListPageItemData;
use App\Http\TerminalMenus\Contracts\MenuSection;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\DataCollectionOf;

/**
 * Tabs, the open one bold with a thick line under it.
 */
final class MenuTabsData extends JournalData implements MenuSection
{
    #[Computed]
    public string $type {
        get => 'tabs';
    }

    /**
     * @param  string  $key
     * @param  list<ListPageItemData>  $tabItems
     * @param  string  $openKey
     */
    public function __construct(
        public readonly string $key,
        #[DataCollectionOf(ListPageItemData::class)]
        public readonly array $tabItems,
        public readonly string $openKey,
    ) {}

    /**
     * The tabs, the one of the key open.
     *
     * @param  string  $key
     * @param  list<ListPageItemData>  $tabItems
     * @param  string  $openKey
     * @return self
     */
    public static function of(string $key, array $tabItems, string $openKey): self
    {
        return new self($key, $tabItems, $openKey);
    }
}
