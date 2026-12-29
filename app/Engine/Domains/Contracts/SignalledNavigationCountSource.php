<?php

declare(strict_types=1);

namespace App\Engine\Domains\Contracts;

/**
 * A source of menu numbers that works out the event groups after which they are read again, beside those of its
 * ReloadSignal, such as one that counts what waits in other domains.
 */
interface SignalledNavigationCountSource extends NavigationCountSource
{
    /**
     * The event groups after which its numbers are read again.
     *
     * @return list<class-string>
     */
    public function reloadSignals(): array;
}
