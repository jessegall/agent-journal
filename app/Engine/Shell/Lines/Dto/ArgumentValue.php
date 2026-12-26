<?php

declare(strict_types=1);

namespace App\Engine\Shell\Lines\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Parsing\SourceSpan;
use App\Engine\Shell\Lines\Casts\SourceSpanCast;
use App\Engine\Shell\Lines\Enums\ArgumentValueType;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\WithCast;

/**
 * One value of a shell argument: plain text, an escape, a quoted range, a parameter or a substitution.
 */
final class ArgumentValue extends JournalDto
{
    /**
     * @param  ArgumentValueType  $type
     * @param  SourceSpan  $span
     * @param  list<self>  $values  the values inside a double quoted range
     * @param  Option<string>  $text  the text the value stands for; none for one that stands for no characters
     */
    public function __construct(
        public readonly ArgumentValueType $type,
        #[WithCast(SourceSpanCast::class)]
        public readonly SourceSpan $span,
        #[DataCollectionOf(self::class)]
        public readonly array $values = [],
        public readonly Option $text = new None(),
    ) {}

    /**
     * A value that stands for its own text.
     */
    public static function ofText(SourceSpan $span, string $text): self
    {
        return self::from([
            'type' => ArgumentValueType::Literal,
            'span' => $span,
            'text' => $text,
        ]);
    }

    /**
     * The value with these values inside its quotes in the place of its own.
     *
     * @param  list<self>  $values
     * @return self
     */
    public function withValues(array $values): self
    {
        return clone ($this, ['values' => $values]);
    }

    /**
     * The pieces of text this value stands for, in order, or none when it is only known when the line runs.
     *
     * @return Option<list<string>>
     */
    public function literalPieces(): Option
    {
        if ($this->type->isExpansion()) {
            return new None();
        }

        if ($this->type->is(ArgumentValueType::DoubleQuoted)) {
            return Argument::literalPiecesOf($this->values);
        }

        return new Some(iterator_to_array($this->text, false));
    }
}
