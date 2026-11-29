<?php

declare(strict_types=1);

namespace App\Connections\Integrations\Enums;

/**
 * Where a module's code comes from: the folder of its manifest, or a separate GitHub repository at a pinned ref.
 */
enum SourceType: string
{
    case Package = 'package';
    case Github = 'github';
}
