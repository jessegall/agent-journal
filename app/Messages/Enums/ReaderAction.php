<?php

declare(strict_types=1);

namespace App\Messages\Enums;

/**
 * What a reader does after its first read of a message: only looks, or takes part beside other readers.
 *
 * @deprecated
 */
enum ReaderAction: string
{
    case Observe = 'observe';
    case Participate = 'participate';
}
