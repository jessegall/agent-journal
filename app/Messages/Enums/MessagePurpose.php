<?php

declare(strict_types=1);

namespace App\Messages\Enums;

/**
 * What a message is for: a message its readers are to read, or a reaction to another message. Both wake their readers.
 *
 * @deprecated
 */
enum MessagePurpose: string
{
    case Message = 'message';
    case Reaction = 'reaction';
}
