<?php

declare(strict_types=1);

namespace Domain\Chat\Enums;

/**
 * What an actor is doing, as a chat mark shows it.
 */
enum ChatMarkType: string
{
    case Working = 'working';
    case Using = 'using';
    case Done = 'done';
    case Failed = 'failed';
}
