<?php

declare(strict_types=1);

namespace Domain\Projects\Enums;

/**
 * Where a project's link to a folder stands: waiting for its script to report a folder, or linked to one.
 */
enum ProjectLinkStatus: string
{
    case Waiting = 'waiting';
    case Linked = 'linked';
}
