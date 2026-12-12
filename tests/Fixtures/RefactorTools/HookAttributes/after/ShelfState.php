<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\HookAttributes;

use App\Engine\Drivers\HookCall;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Enums\HookType;

/**
 * Answers two hook types: one handler is marked, one is not.
 */
final class ShelfState
{
    /**
     * @return iterable<mixed>
     */
    #[Hook(HookType::ToolRequested)]
    public function onToolRequested(HookCall $call): iterable
    {
        return [];
    }

    /**
     * @return iterable<mixed>
     */
    #[Hook(HookType::SessionStarted)]
    public function onSessionStarted(HookCall $call): iterable
    {
        return [];
    }

    /**
     * @return iterable<mixed>
     */
    #[Hook(HookType::StopRequested)]
    public function onStopRequested(HookCall $call): iterable
    {
        return [];
    }
}
