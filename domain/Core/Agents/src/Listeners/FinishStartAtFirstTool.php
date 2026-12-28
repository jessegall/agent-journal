<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Listeners;

use App\Engine\Sessions\Events\HookCalled;
use Domain\Core\Agents\Turns\StartRecorder;

/**
 * Ends the start of an agent at the first tool it uses.
 */
final readonly class FinishStartAtFirstTool
{
    public function __construct(private StartRecorder $starts) {}

    /**
     * Records the end when the call requests a tool and the call before it was about none, such as a prompt.
     */
    public function handle(HookCalled $called): void
    {
        if ($called->isToolRequest() && ! $called->followsTool) {
            $this->starts->finishAll($called->actorId);
        }
    }
}
