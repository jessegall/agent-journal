<?php

declare(strict_types=1);

namespace Domain\Terminals\Dto;

use App\Engine\Data\JournalDto;
use App\Http\Data\ListPageItemData;
use App\Http\TerminalMenus\Actions\MenuAction;
use App\Http\TerminalMenus\Sections\MenuNoticeData;
use Spatie\LaravelData\Attributes\DataCollectionOf;

/**
 * What the first screen in a connected folder shows: the journal, the project, what a new chat starts with, a notice for
 * a choice that is gone, its keys, and the chosen values it sends back with a choice.
 */
final class StartSettings extends JournalDto
{
    /**
     * @param  string  $journalName
     * @param  string  $projectName
     * @param  list<ListPageItemData>  $choiceItems
     * @param  list<MenuAction>  $keys
     * @param  list<MenuNoticeData>  $notices
     * @param  array<string, string>  $values
     * @param  array<string, string>  $refreshValues
     */
    public function __construct(
        public readonly string $journalName,
        public readonly string $projectName,
        #[DataCollectionOf(ListPageItemData::class)]
        public readonly array $choiceItems,
        public readonly array $keys,
        #[DataCollectionOf(MenuNoticeData::class)]
        public readonly array $notices,
        public readonly array $values,
        public readonly array $refreshValues,
    ) {}

    /**
     * The settings with one more notice, which the screen keeps while it is read again under the name it was requested
     * by.
     */
    public function withNotice(string $name, MenuNoticeData $notice): self
    {
        return clone ($this, [
            'notices' => [
                $notice,
                ...$this->notices,
            ],
            'refreshValues' => [
                ...$this->refreshValues,
                'notice' => $name,
            ],
        ]);
    }
}
