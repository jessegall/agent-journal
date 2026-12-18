<?php

declare(strict_types=1);

namespace App\Engine\Shell\Parsing\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Parsing\SourceSpan;
use App\Engine\Parsing\Token;
use App\Engine\Shell\Parsing\Enums\ArgumentValueType;

/**
 * One value of a shell argument: plain text, an escape, a quoted range, a parameter or a substitution.
 */
final class ArgumentValue extends JournalDto
{
    /**
     * @param  ArgumentValueType  $type
     * @param  SourceSpan  $span
     * @param  list<self>  $values  the values inside a double quoted range
     * @param  list<Token>  $tokens  the tokens a substitution runs
     * @param  Option<string>  $text  the text the value stands for; none for one that stands for no characters
     */
    public function __construct(
        public readonly ArgumentValueType $type,
        public readonly SourceSpan $span,
        public readonly array $values = [],
        public readonly array $tokens = [],
        public readonly Option $text = new None(),
    ) {}

    /**
     * A value of the type that stands for the text at the span, with nothing inside it.
     *
     * @param  ArgumentValueType  $type
     * @param  SourceSpan  $span
     * @param  Option<string>  $text  none for a value that stands for no characters
     * @return self
     */
    public static function of(ArgumentValueType $type, SourceSpan $span, Option $text = new None()): self
    {
        return self::from(['type' => $type, 'span' => $span, 'text' => $text]);
    }

    /**
     * The pieces of text this value stands for, in order, or none when it is only known when the line runs.
     *
     * @return Option<list<string>>
     */
    public function literalPieces(): Option
    {
        if ($this->type->isExpansion()) {
            return None::create();
        }

        if ($this->type->isNot(ArgumentValueType::DoubleQuoted)) {
            return new Some(iterator_to_array($this->text, false));
        }

        return Argument::literalPiecesOf($this->values);
    }

    /**
     * The values of this value that run commands, its own self included.
     *
     * @return list<self>
     */
    public function substitutions(): array
    {
        if ($this->type->isSubstitution()) {
            return [
                $this,
            ];
        }

        return Argument::substitutionsOf($this->values);
    }
}
