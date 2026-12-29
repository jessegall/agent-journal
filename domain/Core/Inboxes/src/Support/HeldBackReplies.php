<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Support;

use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Closure;
use Domain\Core\Inboxes\Contracts\AgentMessageGuard;
use Domain\Core\Inboxes\Models\Message;

/**
 * The replies of one turn that a guard held back, so the others are still written.
 */
final class HeldBackReplies
{
    /**
     * The refusal of each reply held back, by its place.
     *
     * @var array<int|string, DomainRefusal>
     */
    private array $refusals = [];

    /**
     * What writing gave; none when a guard held the reply back, which is remembered.
     *
     * @param  int|string  $place
     * @param  Closure(): Option<Message>  $write
     * @return Option<Message>
     */
    public function unlessHeldBack(int|string $place, Closure $write): Option
    {
        try {
            return $write();
        } catch (DomainRefusal $refusal) {
            if ($refusal->refusal !== AgentMessageGuard::REFUSAL) {
                throw $refusal;
            }

            $this->refusals[$place] = $refusal;

            return new None();
        }
    }

    /**
     * The places of the replies held back, as the keys.
     *
     * @return array<int|string, DomainRefusal>
     */
    public function places(): array
    {
        return $this->refusals;
    }

    /**
     * Whether nothing was held back.
     */
    public function isEmpty(): bool
    {
        return $this->refusals === [];
    }

    /**
     * The first of the written messages; refused with the first refusal when none was written.
     *
     * @param  array<int, Message>  $written
     * @return Message
     */
    public function firstOf(array $written): Message
    {
        return array_first($written) ?? throw array_first($this->refusals);
    }
}
