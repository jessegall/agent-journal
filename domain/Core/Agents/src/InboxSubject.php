<?php

declare(strict_types=1);

namespace Domain\Core\Agents;

use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * The subject of an agent's turn about an inbox: the inbox's id after a prefix.
 */
final class InboxSubject
{
    /**
     * What the subject of a turn about an inbox starts with.
     */
    public const string PREFIX = 'inbox:';

    /**
     * The subject of a turn about the inbox.
     */
    public static function of(string $inboxId): string
    {
        return self::PREFIX.$inboxId;
    }

    /**
     * The inbox a run's subject names; none for a run about something other than an inbox.
     *
     * @return Option<string>
     */
    public static function inboxIdOf(string $subject): Option
    {
        if (! str_starts_with($subject, self::PREFIX)) {
            return None::create();
        }

        $prefixLength = strlen(self::PREFIX);

        return new Some(substr($subject, $prefixLength));
    }
}
