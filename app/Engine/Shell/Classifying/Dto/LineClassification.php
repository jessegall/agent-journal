<?php

declare(strict_types=1);

namespace App\Engine\Shell\Classifying\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Shell\Classifying\Enums\Action;
use App\Engine\Shell\Classifying\Enums\ReadOnlyProof;

/**
 * What a shell line does: each segment's classification and the actions of the line's own syntax, such as a redirect
 * that writes a file or a job left in the background.
 */
final class LineClassification extends JournalDto
{
    /**
     * What a line that only reads may do.
     */
    private const array READING_ACTIONS = [Action::Read, Action::VersionControl];

    /**
     * @param  list<SegmentClassification>  $segments
     * @param  list<Action>  $syntaxActions
     */
    public function __construct(
        public readonly array $segments,
        public readonly array $syntaxActions,
    ) {}

    /**
     * Every action of the line, once each, in the order of the actions.
     *
     * @return list<Action>
     */
    public function actions(): array
    {
        $actions = $this->syntaxActions;

        foreach ($this->segments as $segment) {
            array_push($actions, ...$segment->actions);
        }

        return Action::ordered($actions);
    }

    /**
     * Whether every segment of the line is known.
     */
    public function isKnown(): bool
    {
        return array_all($this->segments, self::isKnownSegment(...));
    }

    /**
     * Whether it is proven that the line leaves every file as it is: no segment and no redirect of it can write.
     */
    public function isReadOnly(): bool
    {
        return $this->hasOnlyReadingSegments() && array_all($this->actions(), self::isReadingAction(...));
    }

    /**
     * This line, with nothing proven about whether it only reads.
     */
    public function withoutProof(): self
    {
        return new self(array_map(self::withoutProofOf(...), $this->segments), $this->syntaxActions);
    }

    /**
     * The line's actions and reasons read as one segment of the program given, as a shell running the line does.
     */
    public function asSegmentOf(string $program): SegmentClassification
    {
        $segment = SegmentClassification::known($program, $this->syntaxActions)->withOnlyReads(ReadOnlyProof::Always);

        return $segment->withChildren($this->segments)->withoutTools();
    }

    /**
     * Whether the line has segments and each is proven to leave every file as it is.
     */
    private function hasOnlyReadingSegments(): bool
    {
        return $this->segments !== [] && array_all($this->segments, self::isReadingSegment(...));
    }

    /**
     * The segment, with nothing proven about whether it only reads.
     */
    private static function withoutProofOf(SegmentClassification $segment): SegmentClassification
    {
        return $segment->withOnlyReads(ReadOnlyProof::Unproven);
    }

    /**
     * Whether it is proven that the segment leaves every file as it is.
     */
    private static function isReadingSegment(SegmentClassification $segment): bool
    {
        return $segment->isReadOnly();
    }

    /**
     * Whether the action leaves every file as it is.
     */
    private static function isReadingAction(Action $action): bool
    {
        return in_array($action, self::READING_ACTIONS, true);
    }

    /**
     * Whether the journal knows every action of the segment.
     */
    private static function isKnownSegment(SegmentClassification $segment): bool
    {
        return $segment->isKnown();
    }
}
