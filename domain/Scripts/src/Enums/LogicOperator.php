<?php

declare(strict_types=1);

namespace Domain\Scripts\Enums;

/**
 * @deprecated
 */
enum LogicOperator: string
{
    case And = 'AND';
    case Or = 'OR';
    case Not = 'NOT';
}
