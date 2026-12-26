<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What a message between an agent and its child agent is: the job it starts with, a message meanwhile, a report, or the
 * end of a child agent that wrote no report.
 */
enum WorkMessageType: string
{
    use ComparesSelf;

    case Job = 'job';
    case Message = 'message';
    case Report = 'report';
    case End = 'end';
}
