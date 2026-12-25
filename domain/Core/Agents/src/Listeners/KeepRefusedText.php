<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Listeners;

use App\Engine\Sessions\Contracts\RunTextLog;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Events\HookCalled;
use App\Engine\Sessions\RunDeliveries;

/**
 * Keeps what an agent wrote until a stop the journal refused apart from what it writes after it, so its answer to one
 * message stays when it answers the next with a tool. Words that only closed an answer are no part of this.
 */
final readonly class KeepRefusedText
{
    public function __construct(private RunDeliveries $deliveries, private RunTextLog $texts) {}

    /**
     * Has the texts so far wait like those before a tool of the journal: they stay once the agent writes on after them.
     */
    public function handle(HookCalled $called): void
    {
        if (! $called->isStop() || ! $called->decision->isRefusal()) {
            return;
        }

        $origin = new RunOrigin($called->runId, $called->actorId, $called->subject);

        if ($this->deliveries->wordsClosingReply($origin) === []) {
            $this->texts->noteTool($origin, [], isWork: false);
        }
    }
}
