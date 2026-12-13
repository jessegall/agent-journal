<?php

declare(strict_types=1);

namespace Tests\Fixtures\EnumValueStringValidator\Other\Commands;

use App\Engine\Bus\Contracts\BusMessage;

final readonly class TurnCommand implements BusMessage
{
    public function __construct(public string $phase) {}
}
