<?php

declare(strict_types=1);

namespace App\Engine\Shell\Classifying\Dtos;

use App\Engine\Data\JournalDto;
use App\Engine\Shell\Classifying\Enums\Action;

/**
 * What a shell line does: each segment's classification and the actions of the line's own syntax, such as a redirect
 * that writes a file or a job left in the background.
 */
final class LineClassification extends JournalDto
{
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
     * The line's actions and reasons read as one segment of the program given, as a shell running the line does.
     */
    public function asSegmentOf(string $program): SegmentClassification
    {
        $segment = SegmentClassification::known($program, $this->syntaxActions);

        return $segment->withChildren($this->segments)->withoutTools();
    }

    /**
     * Whether the segment is known.
     */
    private static function isKnownSegment(SegmentClassification $segment): bool
    {
        return $segment->isKnown();
    }
}
