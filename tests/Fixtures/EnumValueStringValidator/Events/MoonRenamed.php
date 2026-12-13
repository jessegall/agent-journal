<?php

declare(strict_types=1);

namespace Tests\Fixtures\EnumValueStringValidator\Events;

use App\Engine\Bus\Contracts\BusMessage;
use Tests\Fixtures\EnumValueStringValidator\Enums\MoonPhase;

final readonly class MoonRenamed implements BusMessage
{
    public function __construct(public string $moonId, public string $name, public MoonPhase $phase) {}
}
