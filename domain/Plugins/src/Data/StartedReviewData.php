<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use Domain\Plugins\Enums\ReviewTime;

/**
 * A review whose agent was just given its work: who started it, the agent with its chat and model, and how long it may
 * take.
 */
final class StartedReviewData extends JournalData
{
    /**
     * @param  string  $id  the id the agent gives its result with
     * @param  string  $actorId
     * @param  string  $agentActorId
     * @param  string  $inboxId
     * @param  string  $model  what the model is called
     * @param  ReviewTime  $minutes
     */
    public function __construct(
        public readonly string $id,
        public readonly string $actorId,
        public readonly string $agentActorId,
        public readonly string $inboxId,
        public readonly string $model,
        public readonly ReviewTime $minutes,
    ) {}
}
