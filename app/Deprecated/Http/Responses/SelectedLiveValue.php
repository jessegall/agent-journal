<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Responses;

use Closure;
use Inertia\LiveProp;

/**
 * A live prop whose listeners are found only when Inertia selects it: its read returns the native live prop with the
 * viewer's listeners, or the plain value for a guest or a missing subject, and Inertia unwraps that once. Until then it
 * declares no listener, so a partial reload that leaves it out looks up nothing.
 *
 * @deprecated
 */
final class SelectedLiveValue extends LiveProp
{
    /**
     * @param  Closure(): mixed  $select
     */
    public function __construct(Closure $select)
    {
        $this->value = $select;
    }

    public function isLive(): bool
    {
        return false;
    }
}
