<?php

declare(strict_types=1);

namespace App\Http\Events;

use App\Http\Enums\PageData;
use App\Http\Navigation\Contracts\LiveValueChanged;

/**
 * One page read became stale: for every page that reads it, or, with a subject, only for the page following that
 * subject.
 *
 * @deprecated
 */
final readonly class PageDataChanged implements LiveValueChanged, WebEvent
{
    public function __construct(public PageData $data, public string|null $subject = null) {}

    public function eventName(): string
    {
        if ($this->subject === null) {
            return $this->data->eventName();
        }

        return $this->data->eventNameFor($this->subject);
    }

    /**
     * @return array<string, never>
     */
    public function deliveredProps(): array
    {
        return [];
    }
}
