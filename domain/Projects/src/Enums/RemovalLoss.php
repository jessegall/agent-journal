<?php

declare(strict_types=1);

namespace Domain\Projects\Enums;

/**
 * What removing a project loses.
 */
enum RemovalLoss
{
    case FilesLost;
    case FolderStays;
    case NothingLost;
}
