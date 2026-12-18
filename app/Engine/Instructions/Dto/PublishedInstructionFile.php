<?php

declare(strict_types=1);

namespace App\Engine\Instructions\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\Option;

/**
 * The pieces of a published AGENTS.md by their key, each the text below the line that names it.
 */
final class PublishedInstructionFile extends JournalDto
{
    /**
     * A piece: the line that names it, and its text up to the next such line or the end.
     */
    private const string PIECE = '/^=== (\S+) ===\n\n(.*?)(?=\n\n=== \S+ ===\n\n|\z)/ms';

    /**
     * @param  array<string, string>  $texts
     */
    private function __construct(public readonly array $texts) {}

    /**
     * The pieces a published text holds.
     */
    public static function fromText(string $text): self
    {
        preg_match_all(self::PIECE, $text, $found);

        $texts = array_combine($found[1], $found[2]);

        return new self($texts);
    }

    /**
     * A file that holds no pieces, as when none is published yet.
     */
    public static function empty(): self
    {
        return new self([]);
    }

    /**
     * The text of the piece of that key.
     *
     * @param  string  $key
     * @return Option<string>
     */
    public function textOf(string $key): Option
    {
        return Option::fromArraysValue($this->texts, $key);
    }
}
