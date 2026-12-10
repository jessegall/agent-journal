<?php

declare(strict_types=1);

namespace Domain\Documents\Dtos;

use App\Search\Data\RecordLocation;
use Domain\Documents\Exceptions\PublicationLocationUnknown;
use Spatie\LaravelData\Dto;

/**
 * An excerpt of a published text as search found it: for a document the revision it was read in, and the line it
 * starts on. Its id never changes for that revision, so a newer revision makes it unavailable instead of moving it.
 *
 * @deprecated
 */
final class PublicationLocation extends Dto
{
    private const string ID_PATTERN = '/^(?:r([1-9][0-9]{0,9})-)?l([1-9][0-9]{0,9})$/';

    private const int EXCERPT_LINES = 40;

    public function __construct(
        public readonly int|null $revision,
        public readonly int $line,
    ) {}

    /**
     * Whether the location id names an excerpt; no location names none.
     */
    public static function isId(string|null $text = null): bool
    {
        return $text !== null && preg_match(self::ID_PATTERN, $text) === 1;
    }

    /**
     * The excerpt an id names; ask isId() first.
     *
     * @throws PublicationLocationUnknown
     */
    public static function fromId(string $id): self
    {
        $hasLocationId = preg_match(self::ID_PATTERN, $id, $match) === 1;

        if (! $hasLocationId) {
            throw PublicationLocationUnknown::for($id);
        }

        return new self($match[1] === '' ? null : (int) $match[1], (int) $match[2]);
    }

    public function id(): string
    {
        if ($this->revision === null) {
            return "l{$this->line}";
        }

        return "r{$this->revision}-l{$this->line}";
    }

    public function location(): RecordLocation
    {
        $label = $this->revision === null ? "Line {$this->line}" : "Revision {$this->revision}, line {$this->line}";

        return new RecordLocation($this->id(), $label);
    }

    /**
     * The text from the excerpt's line on, a few lines of it, for checking the words are still there; empty when
     * the text no longer reaches that line.
     */
    public function excerptOf(string $text): string
    {
        $lines = explode("\n", $text);

        $excerpt = array_slice($lines, $this->line - 1, self::EXCERPT_LINES);

        return implode("\n", $excerpt);
    }

    /**
     * The read arguments that open the text at this excerpt, beside the record's id argument.
     *
     * @return array<string, string|int>
     */
    public function readArguments(): array
    {
        $arguments = [
            'view' => 'body',
            'line_start' => $this->line,
        ];

        if ($this->revision !== null) {
            $arguments['revision'] = $this->revision;
        }

        return $arguments;
    }
}
