<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Contracts;

use App\Engine\Actors\Contracts\Actor;
use Domain\Core\Agents\Dto\AwaitedAnswers;

/**
 * Gives what an agent asked and got no answer to, such as its open questions.
 */
interface AwaitedAnswerSource
{
    /**
     * What the actor has waited for longest, at most this many, with the total that waits.
     */
    public function awaitedBy(Actor $actor, int $most): AwaitedAnswers;
}
