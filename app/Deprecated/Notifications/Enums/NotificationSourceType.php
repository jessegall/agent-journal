<?php

declare(strict_types=1);

namespace App\Deprecated\Notifications\Enums;

/**
 * The business event a notification comes from.
 *
 * @deprecated
 */
enum NotificationSourceType: string
{
    case Question = 'question';
    case Report = 'report';
    case MergeRequest = 'merge_ask';
    case RunOutcome = 'run_outcome';
}
