<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Enums;

/**
 * How much of one record a read gives: its summary, or its context with its long texts.
 *
 * @deprecated
 */
enum ReadView: string
{
    case Summary = 'summary';
    case Context = 'context';

    public function includesText(): bool
    {
        return $this === self::Context;
    }
}
