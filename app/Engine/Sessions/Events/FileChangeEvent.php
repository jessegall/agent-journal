<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\Attributes\PlacedIn;

/**
 * A change of the files a run edited, in the conversation the run is about.
 */
#[PlacedIn]
interface FileChangeEvent extends BusMessage
{
    public string $subject { get; }
}
