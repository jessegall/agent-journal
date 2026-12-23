<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Dto;

/**
 * The pieces of the journal's text of an agent, each under the line that names it.
 */
final readonly class InstructionPieces
{
    /**
     * A piece: the line that names it, and its text up to the next one.
     */
    private const string PIECE = '/^=== ([^\n]+) ===$(.*?)(?=^=== [^\n]+ ===$|\z)/ms';

    /**
     * @param  array<string, string>  $texts  the text of each piece by its name
     */
    private function __construct(private array $texts) {}

    /**
     * The pieces of the text.
     */
    public static function ofText(string $text): self
    {
        preg_match_all(self::PIECE, $text, $found);

        return new self(array_combine($found[1], array_map(trim(...), $found[2])));
    }

    /**
     * The digest of each piece by its name.
     *
     * @return array<string, string>
     */
    public function digests(): array
    {
        return array_map(static fn (string $text): string => hash('sha256', $text), $this->texts);
    }

    /**
     * The pieces that are new or hold another text than those of the digests, as one text.
     *
     * @param  array<string, string>  $digests
     * @return string
     */
    public function changedSince(array $digests): string
    {
        $changed = array_diff_assoc($this->digests(), $digests);
        $sections = [];

        foreach (array_intersect_key($this->texts, $changed) as $name => $text) {
            $sections[] = "=== {$name} ===\n\n{$text}";
        }

        return implode("\n\n", $sections);
    }

    /**
     * The names of the pieces of the digests that are gone.
     *
     * @param  array<string, string>  $digests
     * @return list<string>
     */
    public function goneSince(array $digests): array
    {
        return array_keys(array_diff_key($digests, $this->texts));
    }
}
