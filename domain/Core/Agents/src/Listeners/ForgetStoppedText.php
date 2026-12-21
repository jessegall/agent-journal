<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Listeners;

use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\Contracts\RunTextLog;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Events\DriverRunEnded;

/**
 * Has the pages let go of the words an agent still wrote between the stop of its turn and its end: what it wrote until
 * the stop stands in its message.
 */
final readonly class ForgetStoppedText
{
    public function __construct(private DriverRunStore $runs, private RunTextLog $texts) {}

    /**
     * Forgets the texts of a run that ended because it was stopped.
     */
    public function handle(DriverRunEnded $ended): void
    {
        $origin = new RunOrigin($ended->runId, $ended->actorId, $ended->subject);

        if (! $this->runs->isUnstoppedRun($origin)) {
            $this->texts->clear($origin);
        }
    }
}
