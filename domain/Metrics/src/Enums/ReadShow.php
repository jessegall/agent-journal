<?php

declare(strict_types=1);

namespace Domain\Metrics\Enums;

/**
 * What reading a metric gives: its numbers, the latest one, their sum or their mean.
 */
enum ReadShow: string
{
    case Points = 'points';

    case Last = 'last';

    case Sum = 'sum';

    case Mean = 'mean';
}
