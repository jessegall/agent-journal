<?php

declare(strict_types=1);

namespace Domain\Terminals\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Core\Agents\Contracts\AgentNotice;
use Override;

/**
 * A notice about a machine run's connection, delivered to its agent or main agent.
 */
final class MachineRunNotice extends JournalDto implements AgentNotice
{
    public function __construct(
        private readonly string $recipient,
        private readonly string $key,
        private readonly string $message,
    ) {}

    #[Override]
    public function actorId(): string
    {
        return $this->recipient;
    }

    #[Override]
    public function source(): string
    {
        return $this->key;
    }

    #[Override]
    public function text(): string
    {
        return $this->message;
    }

    #[Override]
    public function messageInboxId(): Option
    {
        return new None();
    }

    #[Override]
    public function messageVersion(): Option
    {
        return new None();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function writerIds(): array
    {
        return [];
    }
}
