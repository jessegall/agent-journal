<?php

declare(strict_types=1);

namespace Domain\Terminals\Dto;

use App\Engine\Data\JournalDto;
use App\Http\TerminalMenus\Data\TerminalMenuItemData;
use Spatie\LaravelData\Attributes\DataCollectionOf;

/**
 * What every tab of the start screen shows around its own content: the line under its title and the bar of all tabs.
 */
final class StartMenuTabFrame extends JournalDto
{
    /**
     * @param  string  $line
     * @param  list<TerminalMenuItemData>  $tabItems  none for a tab shown on its own
     */
    public function __construct(
        public readonly string $line,
        #[DataCollectionOf(TerminalMenuItemData::class)]
        public readonly array $tabItems = [],
    ) {}
}
