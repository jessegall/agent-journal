<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Enums;

/**
 * How a check reports how far it has got.
 *
 * @deprecated
 */
enum ProgressType: string
{
    case ExactTotal = 'exact_total';
    case ToolPercent = 'tool_percent';
    case Indeterminate = 'indeterminate';
}
