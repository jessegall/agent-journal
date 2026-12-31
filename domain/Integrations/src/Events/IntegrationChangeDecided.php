<?php

declare(strict_types=1);

namespace Domain\Integrations\Events;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Integrations\Enums\IntegrationChangeStatus;

/**
 * Raised when somebody decided on a change at a service.
 */
final readonly class IntegrationChangeDecided extends IntegrationChangeUpdated
{
    /**
     * @param  string  $changeId
     * @param  string  $actorId  the agent that prepared the change
     * @param  IntegrationChangeStatus  $status  what was decided: sending or refused
     * @param  string  $title
     * @param  string  $deciderActorId  who decided
     * @param  Option<string>  $reason  why it was refused, when said
     */
    public function __construct(
        string $changeId,
        string $actorId,
        public IntegrationChangeStatus $status,
        public string $title,
        public string $deciderActorId,
        public Option $reason = new None(),
    ) {
        parent::__construct($changeId, $actorId);
    }
}
