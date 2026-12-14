<?php

declare(strict_types=1);

namespace App\Engine\Shell\Parsing\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * How a segment joins the segment after it.
 */
enum Join: string
{
    use ComparesSelf;
    case And = 'and';
    case Or = 'or';
    case Pipe = 'pipe';
    case PipeWithErrors = 'pipe_with_errors';
    case Sequence = 'sequence';
    case Background = 'background';
    case End = 'end';
}
