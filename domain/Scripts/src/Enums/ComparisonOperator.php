<?php

declare(strict_types=1);

namespace Domain\Scripts\Enums;

enum ComparisonOperator: string
{
    case Equal = '==';
    case Different = '!=';
}
