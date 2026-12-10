<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Enums;

/**
 * What zero eligible items means: an allowed empty run, or a configuration problem.
 *
 * @deprecated
 */
enum EmptySelection: string
{
    case AllowedEmpty = 'allowed_empty';
    case ConfigurationProblem = 'configuration_problem';
}
