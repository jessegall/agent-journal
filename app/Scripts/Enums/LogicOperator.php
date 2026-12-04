<?php

declare(strict_types=1);

namespace App\Scripts\Enums;

enum LogicOperator: string
{
    case And = 'AND';
    case Or = 'OR';
    case Not = 'NOT';
}
