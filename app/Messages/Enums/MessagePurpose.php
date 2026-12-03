<?php

declare(strict_types=1);

namespace App\Messages\Enums;

/**
 * What a message is for: a message its readers are to read, or a reaction to another message, which asks its readers
 * nothing and wakes no one.
 */
enum MessagePurpose: string
{
    case Message = 'message';
    case Reaction = 'reaction';

    /**
     * Whether the message is work for its readers, who are woken to read it.
     */
    public function wakesReaders(): bool
    {
        return $this === self::Message;
    }
}
