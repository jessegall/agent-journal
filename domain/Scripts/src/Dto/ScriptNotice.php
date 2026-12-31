<?php

declare(strict_types=1);

namespace Domain\Scripts\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Core\Agents\Contracts\AgentNotice;
use Override;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * The text of a script for an agent, held until its next hook call.
 */
final class ScriptNotice extends JournalDto implements AgentNotice
{
    public function __construct(
        #[Ulid]
        public readonly string $agentActorId,
        public readonly string $occurrenceKey,
        public readonly string $notice,
    ) {}

    #[Override]
    public function actorId(): string
    {
        return $this->agentActorId;
    }

    #[Override]
    public function source(): string
    {
        return "script_notice:{$this->occurrenceKey}:".hash('sha256', $this->notice);
    }

    #[Override]
    public function text(): string
    {
        return $this->notice;
    }

    #[Override]
    public function messageInboxId(): Option
    {
        return None::create();
    }

    #[Override]
    public function messageVersion(): Option
    {
        return None::create();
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
