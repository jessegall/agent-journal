<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Support;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Data\CauseData;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * Someone called something out at a desk.
 */
final readonly class DeskCalled implements BusMessage
{
    /**
     * @param  string  $callId
     * @param  string  $actorId  who called, at their own desk
     * @param  string  $text
     * @param  Option<CauseData>  $cause
     */
    public function __construct(
        public string $callId,
        public string $actorId,
        public string $text,
        public Option $cause = new None(),
    ) {}
}
