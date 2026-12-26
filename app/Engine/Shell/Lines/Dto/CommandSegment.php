<?php

declare(strict_types=1);

namespace App\Engine\Shell\Lines\Dto;

use App\Casts\OptionCast;
use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Parsing\SourceSpan;
use App\Engine\Shell\Lines\Casts\SourceSpanCast;
use App\Engine\Shell\Lines\Enums\Join;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\WithCast;

/**
 * One segment of a shell line, a simple command: where it stands in the line, its program, arguments, assignments and
 * redirects, how it joins the next segment, and what it does.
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
     * @param  Option<string>  $shape  the command without its values, as agents say what it does; none without a program
     * @param  Option<CommandStart>  $behind  the command behind its wrappers; none when only known as the line runs
     * @param  SegmentEffect  $does
     */
    public function __construct(
        #[WithCast(SourceSpanCast::class)]
        public readonly SourceSpan $span,
        #[DataCollectionOf(Argument::class)]
        public readonly array $assignments,
        #[WithCast(OptionCast::class, Argument::class)]
        public readonly Option $program,
        #[DataCollectionOf(Argument::class)]
        public readonly array $arguments,
        #[DataCollectionOf(Redirect::class)]
        public readonly array $redirects,
        public readonly Join $join,
        public readonly Option $shape,
        #[WithCast(OptionCast::class, CommandStart::class)]
        public readonly Option $behind,
        public readonly SegmentEffect $does,
    ) {}

    /**
     * The segment with these words in the place of its own.
     *
     * @param  list<Argument>  $assignments
     * @param  list<Argument>  $arguments
     * @param  list<Redirect>  $redirects
     * @param  Option<Argument>  $program
     * @return self
     */
    public function withWords(
        array $assignments,
        array $arguments,
        array $redirects,
        Option $program = new None(),
    ): self {
        return clone ($this, [
            'assignments' => $assignments,
            'program' => $program,
            'arguments' => $arguments,
            'redirects' => $redirects,
        ]);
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
     * The words of the command behind the wrappers of this segment, its program first; none when that is only known once
     * the line runs.
     *
     * @return list<Argument>
     */
    public function wordsBehindWrappers(): array
    {
        $words = [...$this->program, ...$this->arguments];

        return $this->behind
            ->map(static fn (CommandStart $command): array => array_slice($words, $command->start))
            ->getOrElse([]);
    }

    /**
     * Whether a wrapper of this segment runs its command in a container.
     */
    public function runsInContainer(): bool
    {
        return $this->behind->filter(static fn (CommandStart $command): bool => $command->isInContainer)->isDefined();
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
