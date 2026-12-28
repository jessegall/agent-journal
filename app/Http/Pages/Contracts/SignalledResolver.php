<?php

declare(strict_types=1);

namespace App\Http\Pages\Contracts;

/**
 * A resolver of a live value whose event groups are known only when the value is sent, such as those of the domains that
 * run.
 */
interface SignalledResolver
{
    /**
     * The event groups after which the value is read again; none for a value that never changes.
     *
     * @return list<class-string>
     */
    public function reloadSignals(): array;
}
