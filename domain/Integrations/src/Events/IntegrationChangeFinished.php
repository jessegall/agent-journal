<?php

declare(strict_types=1);

namespace Domain\Integrations\Events;

use Domain\Integrations\Enums\IntegrationChangeStatus;

/**
 * Raised when a change at a service was finished.
 */
final readonly class IntegrationChangeFinished extends IntegrationChangeUpdated
{
    /**
     * @param  string  $changeId
     * @param  string  $actorId  the agent that prepared the change
     * @param  IntegrationChangeStatus  $status  what came of it: sent, failed or unknown
     * @param  string  $title
     * @param  string  $output  what the service gave back, or why nothing came
     */
    public function __construct(
        string $changeId,
        string $actorId,
        public IntegrationChangeStatus $status,
        public string $title,
        public string $output,
    ) {
        parent::__construct($changeId, $actorId);
    }
}
