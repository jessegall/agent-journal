<?php

declare(strict_types=1);

namespace App\Engine\Projects\Enums;

/**
 * What an actor works in: the project's own folder, or a separate copy of it on a branch of its own.
 */
enum FolderMode: string
{
    case ProjectFolder = 'project-folder';
    case SeparateCopy = 'separate-copy';
}
