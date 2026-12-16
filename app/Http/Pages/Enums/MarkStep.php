<?php

declare(strict_types=1);

namespace App\Http\Pages\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * When a conversation writes the line of an action: at the request, once done, as a record card, by the agent itself, as a
 * process, or as a step of a run.
 */
enum MarkStep: string
{
    use ComparesSelf;

    case Request = 'request';
    case Completed = 'completed';
    case Record = 'record';
    case Manual = 'manual';
    case Process = 'process';
    case Lifecycle = 'lifecycle';
}
