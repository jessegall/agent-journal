<?php

declare(strict_types=1);

namespace Domain\Chat;

use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * The subject a driver run works for when it answers a chat: the chat's inbox id after a prefix.
 */
final class ChatSubject
{
    /**
     * What the subject of a run that answers a chat starts with.
     */
    public const string PREFIX = 'inbox:';

    /**
     * The subject of a run that works for the chat.
     */
    public static function of(string $chatId): string
    {
        return self::PREFIX.$chatId;
    }

    /**
     * The chat a run's subject names; none for a run that works for something other than a chat.
     *
     * @return Option<string>
     */
    public static function chatIdOf(string $subject): Option
    {
        if (! str_starts_with($subject, self::PREFIX)) {
            return None::create();
        }

        $prefixLength = strlen(self::PREFIX);

        return new Some(substr($subject, $prefixLength));
    }
}
