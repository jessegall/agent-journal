<?php

declare(strict_types=1);

namespace App\Engine\RequestLog\Queries\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * A kind of query that was not slow before took too long. Its text holds a question mark for each value.
 */
final readonly class SlowQueryFound implements BusMessage
{
    public function __construct(
        public string $type,
        public string $sql,
        public int $milliseconds,
        public string $place,
    ) {}
}
