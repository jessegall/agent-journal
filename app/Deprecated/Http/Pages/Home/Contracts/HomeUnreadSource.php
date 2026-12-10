<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Home\Contracts;

use App\Deprecated\Http\Pages\Home\Data\HomeUnreadData;
use Spatie\LaravelData\Optional;
use App\Deprecated\Http\Pages\Home\Contracts\HomeSource;

/**
 * A Home source that also holds messages for the owner, shown unread at Home's top right.
 *
 * @deprecated
 */
interface HomeUnreadSource extends HomeSource
{
    /**
     * The messages waiting unread here, or none.
     */
    public function unread(): HomeUnreadData|Optional;
}
