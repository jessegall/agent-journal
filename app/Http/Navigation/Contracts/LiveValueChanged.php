<?php

declare(strict_types=1);

namespace App\Http\Navigation\Contracts;

/** A committed change makes one named live value stale. */
interface LiveValueChanged extends ClientUpdate
{
    /** The live event that notifies the browser of the change. */
    public function eventName(): string;
}
