<?php

declare(strict_types=1);

namespace Domain\Integrations\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * Where the check of an import at GitHub stands, before it has a project.
 */
enum ImportCheck: string
{
    use ComparesSelf;

    case Checking = 'checking';
    case Passed = 'passed';
    case Refused = 'refused';
}
