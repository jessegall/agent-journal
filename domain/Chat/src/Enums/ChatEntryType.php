<?php

declare(strict_types=1);

namespace Domain\Chat\Enums;

/**
 * What an entry of a chat is: a message of its inbox or a chat mark.
 */
enum ChatEntryType: string
{
    case Message = 'message';
    case Mark = 'mark';
    case Question = 'question';
}
