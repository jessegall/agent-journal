<?php

declare(strict_types=1);

namespace App\States\Engine\Enums;

/**
 * The names of Core's tools that a domain's texts name to an agent.
 *
 * @deprecated
 */
enum CoreToolName: string
{
    case OutputsRead = 'outputs_read';
}
