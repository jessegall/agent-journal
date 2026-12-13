<?php

declare(strict_types=1);

namespace Tests\Fixtures\EnumValueStringValidator\Events;

use App\Engine\Bus\Contracts\BusMessage;

final readonly class MoonUpdated implements BusMessage
{
    public function __construct(public string $moonId, public string $phase, public string $previousPhase) {}
}
