<?php

declare(strict_types=1);

namespace Domain\Chat\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\Option;
use Domain\Chat\Exceptions\ChatPinRefused;
use Domain\Chat\Models\ChatPin;

/**
 * Whether something can be pinned at the top of a chat: it opens from there, and the agents have room for it.
 */
final class PinSpace extends JournalDto
{
    /**
     * @param  bool  $isDestinationShown
     * @param  bool  $isPinnedByAgent
     * @param  list<string>  $agentDestinations  what the other pins of agents in the chat open, the one pinned last first
     * @param  list<string>  $ownDestinations  those among them the actor pinned itself, in the same order
     */
    public function __construct(
        public readonly bool $isDestinationShown,
        public readonly bool $isPinnedByAgent,
        public readonly array $agentDestinations,
        public readonly array $ownDestinations = [],
    ) {}

    /**
     * Fails for what cannot be opened from the chat, and for an agent when the agents have no room left.
     */
    public function assertAvailable(): void
    {
        if (! $this->isDestinationShown) {
            throw ChatPinRefused::gone();
        }

        if ($this->isPinnedByAgent && $this->isFilledByAgents()) {
            throw ChatPinRefused::agentsFull($this->agentDestinations);
        }
    }

    /**
     * Whether the agents have as many pins in the chat as they may.
     */
    public function isFilledByAgents(): bool
    {
        return count($this->agentDestinations) >= ChatPin::AGENT_PIN_LIMIT;
    }

    /**
     * The web address the actor itself pinned longest ago; none when its pins open only records and messages.
     *
     * @return Option<string>
     */
    public function oldestOwnLink(): Option
    {
        $links = array_filter(
            $this->ownDestinations,
            static fn (string $destination): bool => new PinDestination($destination)->isWebAddress(),
        );

        return Option::fromValue(array_last($links));
    }
}
