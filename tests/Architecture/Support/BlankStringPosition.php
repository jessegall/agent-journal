<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * Where a blank string literal stands, each case naming the place as a fault of BlankStringValidator writes it.
 */
enum BlankStringPosition: string
{
    use ComparesSelf;

    case ParameterDefault = 'parameter default';
    case PropertyDefault = 'property default';
    case Constant = 'constant';
    case EnumCase = 'enum case';
    case Assignment = 'assignment';
    case ArrayItem = 'array item';
    case ArrayKey = 'array key';
    case Comparison = 'comparison';
    case ImplodeGlue = 'implode glue';
    case Argument = 'argument';
    case Fallback = 'fallback';
    case Concatenation = 'concatenation';
    case Returned = 'return';
    case Other = 'other';
}
