<?php

declare(strict_types=1);

namespace App\Engine\Shell\Parsing\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\Option;
use App\Engine\Parsing\SourceSpan;
use App\Engine\Shell\Parsing\Enums\Join;

/**
 * One segment of a shell line, a simple command: where it stands in the line, its program, arguments, assignments and redirects and how it joins the next segment.
 */
final class CommandSegment extends JournalDto
{
    /**
     * @param  SourceSpan  $span
     * @param  list<Argument>  $assignments
     * @param  Option<Argument>  $program  none for a segment of only assignments or redirects
     * @param  list<Argument>  $arguments
     * @param  list<Redirect>  $redirects
     * @param  Join  $join
     */
    public function __construct(
        public readonly SourceSpan $span,
        public readonly array $assignments,
        public readonly Option $program,
        public readonly array $arguments,
        public readonly array $redirects,
        public readonly Join $join,
    ) {}

    /**
     * This segment joined to the segment after it by the join given.
     */
    public function withJoin(Join $join): self
    {
        return clone ($this, ['join' => $join]);
    }

    /**
     * The name of the program this segment runs, when it is written out in the line.
     *
     * @return Option<string>
     */
    public function programName(): Option
    {
        return $this->program->flatMap(self::literalOf(...));
    }

    /**
     * The text an argument stands for, when it is written out.
     *
     * @param  Argument  $argument
     * @return Option<string>
     */
    private static function literalOf(Argument $argument): Option
    {
        return $argument->literal();
    }
}
