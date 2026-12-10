<?php

declare(strict_types=1);

namespace Domain\Chat\Enums;

/**
 * What a chat mark says an actor is doing.
 */
enum ChatMarkType: string
{
    case Working = 'working';
    case Using = 'using';
    case Done = 'done';
    case Failed = 'failed';
}
