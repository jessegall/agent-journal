<?php

declare(strict_types=1);

namespace App\Http\Data\Concerns;

use App\Http\Data\PageActionData;
use Closure;
use Spatie\LaravelData\Optional;

/**
 * What a reader shows with at most one action on it, such as a line or a notice.
 */
trait HasOfferedAction
{
    /**
     * The same, without its action when that is not offered.
     *
     * @param  Closure(PageActionData): bool  $isOffered
     * @return static
     */
    public function offering(Closure $isOffered): static
    {
        if ($this->action instanceof PageActionData && ! $isOffered($this->action)) {
            return clone ($this, ['action' => Optional::create()]);
        }

        return $this;
    }
}
