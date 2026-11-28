<?php

declare(strict_types=1);

namespace App\Messages\Enums;

/**
 * What a reader does after its first read of a message: only looks, claims the work for itself alone, or takes part
 * beside other readers.
 */
enum ReaderAction: string
{
    case Observe = 'observe';
    case Claim = 'claim';
    case Participate = 'participate';
}
