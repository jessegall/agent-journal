<?php

declare(strict_types=1);

namespace App\Engine\Shell\Parsing\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Parsing\SourceSpan;
use App\Engine\Parsing\Token;
use App\Engine\Shell\Parsing\Enums\ArgumentValueType;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * One value of a shell argument: plain text, an escape, a quoted range, a parameter or a substitution.
 */
final class ArgumentValue extends JournalDto
{
    /**
     * @param  ArgumentValueType  $type
     * @param  SourceSpan  $span
     * @param  string  $text
     * @param  list<self>  $values  the values inside a double quoted range
     * @param  list<Token>  $tokens  the tokens a substitution runs
     */
    public function __construct(
        public readonly ArgumentValueType $type,
        public readonly SourceSpan $span,
        public readonly string $text,
        public readonly array $values = [],
        public readonly array $tokens = [],
    ) {}

    /**
     * A value of the type that stands for the text at the span, with nothing inside it.
     */
    public static function of(ArgumentValueType $type, SourceSpan $span, string $text): self
    {
        return self::from([
            'type' => $type,
            'span' => $span,
            'text' => $text,
        ]);
    }

    /**
     * The text this value stands for, or none when it is only known when the line runs.
     *
     * @return Option<string>
     */
    public function literal(): Option
    {
        if ($this->type->isExpansion()) {
            return None::create();
        }

        if ($this->type->isNot(ArgumentValueType::DoubleQuoted)) {
            return new Some($this->text);
        }

        return Argument::literalOf($this->values);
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
