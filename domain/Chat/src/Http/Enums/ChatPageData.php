<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Enums;

use App\Http\Concerns\NamesPageDataEvents;
use App\Http\Contracts\LivePageData;

/**
 * The chat's own data that live props follow by name.
 *
 * @deprecated
 */
enum ChatPageData: string implements LivePageData
{
    use NamesPageDataEvents;

    case Messages = 'chatMessages';
}
