<?php

declare(strict_types=1);

namespace App\Projects\Enums;

/**
 * Where a project's files come from: the installation's configured source, or a folder the installation exports, whose
 * verified project folder the workspace names.
 */
enum ProjectSourceType: string
{
    case Installation = 'installation';
    case Folder = 'folder';
}
