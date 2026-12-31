<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use Domain\Core\Agents\Contracts\AgentNotice;
use Override;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * A notice for an agent about a journal record.
 */
final class RecordNotice extends JournalDto implements AgentNotice
{
    public function __construct(
        #[Ulid]
        public readonly string $agentActorId,
        public readonly RecordReference $record,
        public readonly string $line,
    ) {}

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
        return $this->record->toText();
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
