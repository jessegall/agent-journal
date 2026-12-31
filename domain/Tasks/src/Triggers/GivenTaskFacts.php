<?php

declare(strict_types=1);

namespace Domain\Tasks\Triggers;

use App\Engine\Triggers\Dto\TriggerFacts;
use App\Engine\Triggers\SpokenWords;

/**
 * The task an agent was given, as the words of its title and brief.
 */
final class GivenTaskFacts extends TriggerFacts
{
    public function __construct(string $actorId, public readonly SpokenWords $words)
    {
        parent::__construct($actorId);
    }
}
