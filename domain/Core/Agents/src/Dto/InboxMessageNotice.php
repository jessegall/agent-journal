<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use Domain\Core\Agents\Contracts\AgentNotice;
use Domain\Core\Inboxes\Models\Message;
use Override;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * A message that waits for an agent in an inbox.
 */
final class InboxMessageNotice extends JournalDto implements AgentNotice
{
    private function __construct(
        #[Ulid]
        public readonly string $agentActorId,
        #[Ulid]
        public readonly string $inboxId,
        #[Ulid]
        public readonly string $messageId,
        public readonly string $messageText,
        public readonly int $version,
        #[Ulid]
        public readonly string $writerId,
    ) {}

    /**
     * The message of the inbox, waiting for the agent, with its text as the agent reads it.
     */
    public static function of(
        string $agentActorId,
        string $inboxId,
        string $messageId,
        string $messageText,
        int $version,
        string $writerId,
    ): self {
        return new self(
            $agentActorId,
            $inboxId,
            $messageId,
            $messageText,
            $version,
            $writerId,
        );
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
        return RecordReference::to(Message::class, $this->messageId)->toText();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function text(): string
    {
        return __('agents.prompts.new_message', ['message' => $this->messageText]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function writerIds(): array
    {
        return [$this->writerId];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function messageInboxId(): Option
    {
        return Option::fromValue($this->inboxId);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function messageVersion(): Option
    {
        return Option::fromValue($this->version);
    }
}
