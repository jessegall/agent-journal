<?php

declare(strict_types=1);

namespace Domain\Automation\Dto;

use App\Engine\Data\JournalDto;
use Illuminate\Support\Str;

/**
 * The words somebody typed as a part of a sentence, made ready to stand on their own.
 */
final class SpokenText extends JournalDto
{
    private function __construct(public readonly string $text) {}

    /**
     * The words without the spaces around them.
     */
    public static function of(string $text): self
    {
        return new self(trim($text));
    }

    /**
     * The words inside the straight or curly quotes they stand in; the same words when they stand in none.
     */
    public function withoutQuotes(): self
    {
        $inside = preg_replace('/^(?:"([^"]+)"|“([^”]+)”)$/u', '$1$2', $this->text);

        return self::of((string) $inside);
    }

    /**
     * The words with a capital first.
     */
    public function capitalised(): self
    {
        return new self(Str::ucfirst($this->text));
    }
}
