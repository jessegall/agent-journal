<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Closure;
use Domain\Core\Inboxes\Contracts\AgentMessageGuard;

/**
 * Writes the words of an agent that nobody waits for, so a guard's refusal does not stop the work around it.
 */
final readonly class HeldBackMessages
{
    /**
     * What writing gave; none when a guard held the message back, which the agent is told at its next hook.
     *
     * @template TWritten
     *
     * @param  Closure(): TWritten  $write
     * @return Option<TWritten>
     */
    public static function unlessHeldBack(Closure $write): Option
    {
        try {
            return new Some($write());
        } catch (DomainRefusal $refusal) {
            if ($refusal->refusal !== AgentMessageGuard::REFUSAL) {
                throw $refusal;
            }

            return new None();
        }
    }
}
