<?php

declare(strict_types=1);

namespace Domain\Projects\Enums;

/**
 * What a command may do with the folder of a project.
 */
enum FolderAccess
{
    case ReadOnly;

    case Writable;
}
