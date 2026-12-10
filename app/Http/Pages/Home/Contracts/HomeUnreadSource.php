<?php

declare(strict_types=1);

namespace App\Http\Pages\Home\Contracts;

use App\Http\Pages\Home\Data\HomeUnreadData;
use Spatie\LaravelData\Optional;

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
