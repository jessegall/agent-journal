<?php

declare(strict_types=1);

namespace Domain\Toolkits\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * How the check of one program of a build ended.
 */
enum CheckStatus: string
{
    use ComparesSelf;

    case Passed = 'passed';
    case Failed = 'failed';
    case Interrupted = 'interrupted';
    case NotRun = 'not_run';
}
