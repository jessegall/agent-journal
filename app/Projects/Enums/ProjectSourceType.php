<?php

declare(strict_types=1);

namespace App\Projects\Enums;

/**
 * Where a project's files come from: the installation's configured source, a folder a connected machine linked, or a
 * repository the journal cloned for its own volume.
 */
enum ProjectSourceType: string
{
    case Installation = 'installation';
    case Binding = 'binding';
    case Import = 'import';
}
