<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Listeners;

use App\Engine\Sessions\Contracts\RunTextLog;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Events\HookCalled;
use App\Engine\Sessions\RunDeliveries;

/**
 * Lets go of the words an agent only closed its answer with, when the journal keeps it working after them: they would
 * stand in the chat beside the answer at its next tool.
 */
final readonly class LetGoOfClosingWords
{
    public function __construct(private RunDeliveries $deliveries, private RunTextLog $texts) {}

    /**
     * Counts the words of a refused stop as written when they came right after the answer.
     */
    public function handle(HookCalled $called): void
    {
        if (! $called->isStop() || ! $called->decision->isRefusal()) {
            return;
        }

        $origin = new RunOrigin($called->runId, $called->actorId, $called->subject);

        foreach ($this->deliveries->wordsClosingAnswer($origin) as $words) {
            $this->texts->letGo($origin, $words);
        }
    }
}
