<?php

declare(strict_types=1);

namespace App\Scripts\Enums;

enum ComparisonOperator: string
{
    case Equal = '==';
    case Different = '!=';
}
