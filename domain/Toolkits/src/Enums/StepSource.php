<?php

declare(strict_types=1);

namespace Domain\Toolkits\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * Where an install step was reviewed: shipped with the journal, a checked release archive, the agent's image itself,
 * which already holds the programs, so nothing is installed and a build only checks them, or a few Dockerfile lines the
 * agent image runs as root, whose programs land on the PATH.
 */
enum StepSource: string
{
    use ComparesSelf;

    case Shipped = 'shipped';
    case Archive = 'archive';
    case Base = 'base';
    case Lines = 'lines';
}
