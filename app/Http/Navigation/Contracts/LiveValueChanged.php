<?php

declare(strict_types=1);

namespace App\Http\Navigation\Contracts;

/** A committed change makes one named live value stale. */
interface LiveValueChanged extends ClientUpdate
{
    /** The live event that tells the browser which value changed. */
    public function eventName(): string;
}
