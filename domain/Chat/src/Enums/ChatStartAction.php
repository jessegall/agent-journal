<?php

declare(strict_types=1);

namespace Domain\Chat\Enums;

/**
 * What asked for a new chat: a user in the form, or an agent for its user.
 */
enum ChatStartAction: string
{
    case ByUser = 'user';
    case ByAgent = 'agent';
}
