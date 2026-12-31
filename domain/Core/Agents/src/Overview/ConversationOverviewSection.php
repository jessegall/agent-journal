<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Overview;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Overview\Contracts\OverviewSection;
use Domain\Core\Agents\Contracts\CurrentInbox;
use Domain\Core\Agents\Messages\TakeoverTextWriter;
use Override;

/**
 * What an agent back from another driver missed in the chat it works in, in its overview.
 */
final readonly class ConversationOverviewSection implements OverviewSection
{
    public function __construct(private CurrentInbox $inbox, private TakeoverTextWriter $texts) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function heading(): string
    {
        return __('agents.overview.conversation');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function priority(): int
    {
        return 100;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function linesFor(Actor $actor): array
    {
        return $this->inbox->id()
            ->flatMap($this->texts->textFor($actor, ?))
            ->map(static fn (string $text): array => [$text])
            ->getOrElse([]);
    }
}
