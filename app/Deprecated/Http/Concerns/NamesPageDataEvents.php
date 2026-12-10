<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Concerns;

/**
 * The event names of a backed enum of live page data, read from each case's value.
 *
 * @deprecated
 */
trait NamesPageDataEvents
{
    public function eventName(): string
    {
        return 'page.data.'.$this->value;
    }

    public function eventNameFor(string $subject): string
    {
        return $this->eventName().'.'.$subject;
    }
}
