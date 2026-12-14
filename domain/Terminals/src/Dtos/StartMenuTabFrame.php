<?php

declare(strict_types=1);

namespace Domain\Terminals\Dtos;

use App\Engine\Data\JournalDto;
use App\Http\Data\ListPageItemData;
use Spatie\LaravelData\Attributes\DataCollectionOf;

/**
 * What every tab of the start screen shows around its own content: the line under its title and the bar of all tabs.
 */
final class StartMenuTabFrame extends JournalDto
{
    /**
     * @param  string  $line
     * @param  list<ListPageItemData>  $tabItems
     */
    public function __construct(
        public readonly string $line,
        #[DataCollectionOf(ListPageItemData::class)]
        public readonly array $tabItems,
    ) {}
}
