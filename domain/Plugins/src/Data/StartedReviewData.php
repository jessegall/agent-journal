<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use Domain\Plugins\Enums\ReviewTime;
use Spatie\LaravelData\Attributes\Validation\Ulid;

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
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $actorId,
        #[Ulid]
        public readonly string $agentActorId,
        #[Ulid]
        public readonly string $inboxId,
        public readonly string $model,
        public readonly ReviewTime $minutes,
    ) {}
}
