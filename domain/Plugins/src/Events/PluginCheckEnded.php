<?php

declare(strict_types=1);

namespace Domain\Plugins\Events;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Engine\Shell\Events\JournalWorkEnded;
use Domain\Plugins\Enums\CheckRunState;
use Domain\Plugins\Models\PluginCheckRun;
use Override;

/**
 * A check run ended with its one outcome, for the actor that started it, on the snapshot it read under the grant
 * revision it started with.
 */
final readonly class PluginCheckEnded implements JournalWorkEnded, PluginRunEvent
{
    /**
     * @param  string  $pluginId
     * @param  string  $runId
     * @param  string  $actorId
     * @param  int  $grantRevision
     * @param  CheckRunState  $state
     * @param  int  $findings
     * @param  Option<string>  $checkoutId  none for the linked folder
     * @param  Option<string>  $snapshotDigest  none for a run that read no snapshot
     */
    public function __construct(
        public string $pluginId,
        public string $runId,
        public string $actorId,
        public int $grantRevision,
        public CheckRunState $state,
        public int $findings,
        public Option $checkoutId = new None(),
        public Option $snapshotDigest = new None(),
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function endedWork(): RecordReference
    {
        return RecordReference::to(PluginCheckRun::class, $this->runId);
    }
}
