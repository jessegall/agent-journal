<?php

declare(strict_types=1);

namespace Domain\Terminals\Dtos;

use App\Engine\Data\JournalDto;
use App\Http\Data\ListPageItemData;
use App\Http\TerminalMenus\Data\MenuKeyData;
use Spatie\LaravelData\Attributes\DataCollectionOf;

/**
 * What the first screen in a connected folder shows: the journal, the project, what a new chat starts with, and its keys.
 */
final class StartSettings extends JournalDto
{
    /**
     * @param  string  $journalName
     * @param  string  $projectName
     * @param  list<ListPageItemData>  $choiceItems
     * @param  list<MenuKeyData>  $keys
     */
    public function __construct(
        public readonly string $journalName,
        public readonly string $projectName,
        #[DataCollectionOf(ListPageItemData::class)]
        public readonly array $choiceItems,
        #[DataCollectionOf(MenuKeyData::class)]
        public readonly array $keys,
    ) {}
}
