<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Drivers\Contracts\AgentNotice;
use Override;
use PhpOption\None;
use PhpOption\Option;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * A command an agent waited on that ended, with the notice that says how, for the inbox it worked in.
 */
final class FinishedWaitNotice extends JournalDto implements AgentNotice
{
    private function __construct(
        #[Ulid]
        public readonly string $agentActorId,
        #[Ulid]
        public readonly string $inboxId,
        public readonly string $notice,
    ) {}

    /**
     * The ended wait of the agent in the inbox.
     */
    public static function of(string $agentActorId, string $inboxId, string $notice): self
    {
        return new self($agentActorId, $inboxId, $notice);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function actorId(): string
    {
        return $this->agentActorId;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function source(): string
    {
        return 'wait:'.hash('sha256', $this->notice);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function text(): string
    {
        return $this->notice;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function messageInboxId(): Option
    {
        return None::create();
    }
}
