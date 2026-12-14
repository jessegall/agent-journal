<?php

declare(strict_types=1);

namespace Domain\Core\Agents;

use Domain\Core\Agents\Exceptions\AgentRefused;
use PhpOption\None;
use PhpOption\Option;

/**
 * The subject of an agent's turn about an inbox: the inbox's id after a prefix. Nothing else writes or reads that text.
 */
final class InboxSubject
{
    private const string PREFIX = 'inbox:';

    /**
     * The subject of a turn about the inbox.
     */
    public static function of(string $inboxId): string
    {
        if ($inboxId === '') {
            throw AgentRefused::subjectWithoutInbox();
        }

        return self::PREFIX.$inboxId;
    }

    /**
     * The inbox a run's subject names; none for a run about something other than an inbox.
     *
     * @param  string  $subject
     * @return Option<string>
     */
    public static function inboxIdOf(string $subject): Option
    {
        if (! str_starts_with($subject, self::PREFIX)) {
            return None::create();
        }

        $prefixLength = strlen(self::PREFIX);

        return Option::fromValue(substr($subject, $prefixLength), '');
    }
}
