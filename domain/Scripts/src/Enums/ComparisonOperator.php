<?php

declare(strict_types=1);

namespace Domain\Scripts\Enums;

/**
 * @deprecated
 */
enum ComparisonOperator: string
{
    case Equal = '==';
    case Different = '!=';
}
