<?php

declare(strict_types=1);

namespace Domain\Chat\Enums;

/**
 * Which tabs close around the tab of a chat.
 */
enum ChatTabSide: string
{
    case Others = 'others';
    case Left = 'left';
    case Right = 'right';
    case All = 'all';

    /**
     * The tabs that close, of those in their order; none beside a chat that has no tab.
     *
     * @param  list<string>  $tabIds
     * @param  string  $chatId
     * @return list<string>
     */
    public function closedAmong(array $tabIds, string $chatId): array
    {
        $place = array_search($chatId, $tabIds, true);

        return match ($this) {
            self::Others => array_values(array_diff($tabIds, [$chatId])),
            self::Left => $place === false ? [] : array_slice($tabIds, 0, $place),
            self::Right => $place === false ? [] : array_slice($tabIds, $place + 1),
            self::All => $tabIds,
        };
    }
}
