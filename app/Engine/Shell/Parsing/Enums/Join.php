<?php

declare(strict_types=1);

namespace App\Engine\Shell\Parsing\Enums;

/**
 * How a segment joins the segment after it.
 */
enum Join: string
{
    case And = 'and';
    case Or = 'or';
    case Pipe = 'pipe';
    case PipeWithErrors = 'pipe_with_errors';
    case Sequence = 'sequence';
    case Background = 'background';
    case End = 'end';
}
