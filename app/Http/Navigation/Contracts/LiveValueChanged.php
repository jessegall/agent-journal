<?php

declare(strict_types=1);

namespace App\Http\Navigation\Contracts;

/** A committed change makes one named live value stale. */
interface LiveValueChanged extends ClientUpdate
{
    public function eventName(): string;
}
