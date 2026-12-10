<?php

declare(strict_types=1);

namespace Domain\Chat\Enums;

/**
 * What Home offers for an agent: open its live session's terminal, start or resume one when it is idle, switch a live one to
 * another driver, retry a switch whose start failed, or recheck one whose stop or start is unconfirmed.
 *
 * @deprecated
 */
enum AgentAction: string
{
    case Stop = 'stop';

    /**
     * The actions an agent in this state takes: a live agent can be stopped; a retired or idle one takes none.
     *
     * @return list<self>
     */
    public static function offeredFor(bool $isRetired, bool $isLive): array
    {
        if (self::isAvailableForLiveAgent($isRetired, $isLive)) {
            return [self::Stop];
        }

        return [];
    }

    private static function isAvailableForLiveAgent(bool $isRetired, bool $isLive): bool
    {
        return ! $isRetired && $isLive;
    }
}
