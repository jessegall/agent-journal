<?php

declare(strict_types=1);

namespace App\Engine\Shell\Lines\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Parsing\SourceSpan;
use App\Engine\Shell\Lines\Casts\SourceSpanCast;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\WithCast;

/**
 * One argument of a shell line, the program or what it is given, made of the values it is written with.
 */
final class Argument extends JournalDto
{
    /**
     * @param  SourceSpan  $span
     * @param  list<ArgumentValue>  $values
     */
    public function __construct(
        #[WithCast(SourceSpanCast::class)]
        public readonly SourceSpan $span,
        #[DataCollectionOf(ArgumentValue::class)]
        public readonly array $values,
    ) {}

    /**
     * An argument of plain text that stands nowhere in a line.
     */
    public static function plain(string $text): self
    {
        $span = new SourceSpan(0, 0);

        return self::from([
            'span' => $span,
            'values' => [ArgumentValue::ofText($span, $text)],
        ]);
    }

    /**
     * The argument with these values in the place of its own.
     *
     * @param  list<ArgumentValue>  $values
     * @return self
     */
    public function withValues(array $values): self
    {
        return clone ($this, ['values' => $values]);
    }

    /**
     * The text this argument stands for, or none when a value is only known when the line runs.
     *
     * @return Option<string>
     */
    public function literal(): Option
    {
        return self::literalOf($this->values);
    }

    /**
     * Whether the argument is written out and fits the pattern.
     */
    public function matches(string $pattern): bool
    {
        return $this->literal()
            ->filter(static fn (string $text): bool => preg_match($pattern, $text) === 1)
            ->isDefined();
    }

    /**
     * The text the values stand for together, or none when one is only known when the line runs.
     *
     * @param  list<ArgumentValue>  $values
     * @return Option<string>
     */
    public static function literalOf(array $values): Option
    {
        return self::literalPiecesOf($values)->map(implode(...));
    }

    /**
     * The pieces of text the values stand for together, in order, or none when one is only known when the line runs.
     *
     * @param  list<ArgumentValue>  $values
     * @return Option<list<string>>
     */
    public static function literalPiecesOf(array $values): Option
    {
        $pieces = [];

        foreach ($values as $value) {
            $valuePieces = $value->literalPieces();

            if ($valuePieces->isEmpty()) {
                return new None();
            }

            array_push($pieces, ...$valuePieces->get());
        }

        return new Some($pieces);
    }
}
