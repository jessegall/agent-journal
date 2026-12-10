<?php

declare(strict_types=1);

namespace App\Deprecated\States\Engine\Enums;

/**
 * The delivery stage at which an event can fail.
 *
 * @deprecated
 */
enum StateEventStage: string
{
    case Collection = 'collection';
    case Effects = 'effects';
}
