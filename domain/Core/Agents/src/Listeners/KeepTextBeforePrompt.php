<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Listeners;

use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Events\HookCalled;
use Domain\Core\Agents\Support\ShownTextKeeper;

/**
 * Keeps what is left of a stopped turn as a message of its own when the next prompt comes, so it is never taken for a part
 * of the next turn.
 */
final readonly class KeepTextBeforePrompt
{
    public function __construct(private ShownTextKeeper $texts) {}

    /**
     * Writes the text of the stopped turn that stands in no message yet.
     */
    public function handle(HookCalled $called): void
    {
        if ($called->isPrompt() && $called->wasStopped) {
            $this->texts->keep(new RunOrigin($called->runId, $called->actorId, $called->subject));
        }
    }
}
