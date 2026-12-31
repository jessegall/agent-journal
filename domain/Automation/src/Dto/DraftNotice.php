<?php

declare(strict_types=1);

namespace Domain\Automation\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use Domain\Automation\Models\AutomationDraft;
use Domain\Core\Agents\Contracts\AgentNotice;
use Override;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * The line that gives an agent a draft of its user, with the message that comes with it.
 */
final class DraftNotice extends JournalDto implements AgentNotice
{
    private function __construct(
        #[Ulid]
        public readonly string $agentActorId,
        public readonly string $source,
        public readonly string $line,
    ) {}

    /**
     * The notice of the draft for the agent.
     */
    public static function of(string $agentActorId, AutomationDraft $draft, string $line): self
    {
        return new self($agentActorId, RecordReference::of($draft)->toText(), $line);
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
        return $this->source;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function text(): string
    {
        return $this->line;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function writerIds(): array
    {
        return [];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function messageInboxId(): Option
    {
        return None::create();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function messageVersion(): Option
    {
        return None::create();
    }
}
