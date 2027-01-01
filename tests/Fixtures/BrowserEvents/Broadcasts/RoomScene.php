<?php

declare(strict_types=1);

namespace Tests\Fixtures\BrowserEvents\Broadcasts;

use App\Http\Live\LiveValueShown;

final readonly class RoomScene extends LiveValueShown
{
    protected static function valueName(): string
    {
        return 'roomScene';
    }
}
