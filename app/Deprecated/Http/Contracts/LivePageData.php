<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Contracts;

/**
 * Data a live prop follows by name: the page that shows it reads it again when its event is broadcast, for all of it
 * or for one subject.
 *
 * @deprecated
 */
interface LivePageData
{
    public function eventName(): string;

    /**
     * The event of this data about one subject, such as one sign-in start, so only the page following it reads again.
     */
    public function eventNameFor(string $subject): string;
}
