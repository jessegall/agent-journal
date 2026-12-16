<?php

declare(strict_types=1);

namespace Domain\Toolkits\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * Where an install step was reviewed: shipped with the journal, or a checked release archive.
 */
enum StepSource: string
{
    use ComparesSelf;

    case Shipped = 'shipped';
    case Archive = 'archive';
}
