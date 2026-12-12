<?php

declare(strict_types=1);

namespace Tests\Fixtures\GlobalEvents;

use App\Engine\Bus\Concerns\RaisesEvents;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\EventRaiser;
use Illuminate\Support\Facades\Event;

final class SendsEvents implements EventRaiser
{
    use RaisesEvents;

    public function send(BusMessage $message): void
    {
        event($message);
        Event::dispatch($message);
        $this->raise($message);
    }
}
