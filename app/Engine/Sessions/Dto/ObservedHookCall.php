<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;

/**
 * A hook call of a run with the response the states gave it.
 */
final class ObservedHookCall extends JournalDto
{
    public function __construct(
        public readonly HookCall $call,
        public readonly HookResponse $response,
    ) {}
}
