<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Core\Agents\Contracts\AgentNotice;
use Override;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * A notice for an agent in one of its inboxes, such as a command it waited on that ended or a reaction to its message.
 */
final class TextNotice extends JournalDto implements AgentNotice
{
    /**
     * @param  string  $agentActorId
     * @param  string  $inboxId
     * @param  string  $notice
     * @param  list<string>  $writers
     * @param  Option<string>  $about
     */
    private function __construct(
        #[Ulid]
        public readonly string $agentActorId,
        #[Ulid]
        public readonly string $inboxId,
        public readonly string $notice,
        public readonly array $writers,
        public readonly Option $about,
    ) {}

    /**
     * The notice for the agent in the inbox.
     *
     * @param  string  $agentActorId
     * @param  string  $inboxId
     * @param  string  $notice
     * @param  list<string>  $writerIds  who wrote the news; empty for the journal's own
     * @param  Option<string>  $source  what it is about; none for one told apart by its words
     * @return self
     */
    public static function of(
        string $agentActorId,
        string $inboxId,
        string $notice,
        array $writerIds = [],
        Option $source = new None(),
    ): self {
        return new self($agentActorId, $inboxId, $notice, $writerIds, $source);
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
        $nameOfWords = 'notice:'.hash('sha256', $this->notice);

        return $this->about->getOrElse($nameOfWords);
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
    public function writerIds(): array
    {
        return $this->writers;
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
