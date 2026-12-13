<?php

declare(strict_types=1);

namespace Domain\Chat\Enums;

/**
 * Who closes a docked card: the user from the page, or an agent with its tool.
 */
enum DockItemCloser: string
{
    case User = 'user';
    case Agent = 'agent';
}
