<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Triggers\Enums\MessageSender;
use Domain\Core\Agents\Messages\OutsideText;

/**
 * Who wrote a message, as an agent reads it: the name, the label with what is behind it, and whether it is a user, an
 * agent, the journal or someone from outside.
 */
final class MessageWriter extends JournalDto
{
    /**
     * @param  string  $name
     * @param  string  $label
     * @param  MessageSender  $sender
     * @param  list<string>  $warnings  the lines that say which words from outside an agent that wrote got
     */
    public function __construct(
        public readonly string $name,
        public readonly string $label,
        public readonly MessageSender $sender,
        public readonly array $warnings = [],
    ) {}

    /**
     * Whether it is someone who is no user or agent here.
     */
    public function isOutside(): bool
    {
        return $this->sender->is(MessageSender::Outside);
    }

    /**
     * The words as the agent reads them: those of a user or an agent here as they are, any other as a quote.
     */
    public function wordsOf(string $body): string
    {
        if ($this->isOutside() && filled($body)) {
            return OutsideText::quoteOf($body);
        }

        return $body;
    }

    /**
     * The words on a line after who wrote them; words from outside stand as a quote below it.
     */
    public function lineOf(string $body): string
    {
        if ($this->isOutside()) {
            return "{$this->label}:\n\n{$this->wordsOf($body)}";
        }

        return "{$this->name}: {$body}";
    }
}
