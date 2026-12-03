<?php

declare(strict_types=1);

namespace App\States\Contracts\Events;

use App\Bus\Contracts\Events\RepliedAtOnce;
use App\States\Data\StackTarget;

interface PlacesWork extends RepliedAtOnce
{
    public StackTarget $target { get; }
}
