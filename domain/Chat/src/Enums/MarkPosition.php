<?php

declare(strict_types=1);

namespace Domain\Chat\Enums;

/**
 * Where a chat mark shows: as a line of its own in the transcript, or on the card of the record it stands for, docked.
 *
 * @deprecated
 */
enum MarkPosition: string
{
    case Line = 'line';
    case Docked = 'docked';
}
