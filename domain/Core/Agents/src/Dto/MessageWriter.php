<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Dto;

use App\Engine\Data\JournalDto;
use Domain\Core\Agents\Messages\OutsideText;

/**
 * Who wrote a message, as an agent reads it: the name, the label with what is behind it, and whether it is someone who
 * is no user or agent here.
 */
final class MessageWriter extends JournalDto
{
    public function __construct(
        public readonly string $name,
        public readonly string $label,
        public readonly bool $isOutside = false,
    ) {}

    /**
     * The words as the agent reads them: those of a user or an agent here as they are, any other as a quote.
     */
    public function wordsOf(string $body): string
    {
        if ($this->isOutside && trim($body) !== '') {
            return OutsideText::quoteOf($body);
        }

        return $body;
    }

    /**
     * The words on a line after who wrote them; words from outside stand as a quote below it.
     */
    public function lineOf(string $body): string
    {
        if ($this->isOutside) {
            return "{$this->label}:\n\n{$this->wordsOf($body)}";
        }

        return "{$this->name}: {$body}";
    }
}
