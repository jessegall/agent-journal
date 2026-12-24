<?php

declare(strict_types=1);

namespace App\Engine\Shell\Parsing\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Parsing\SourceSpan;
use App\Engine\Shell\Parsing\Enums\ArgumentValueType;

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
        public readonly SourceSpan $span,
        public readonly array $values,
    ) {}

    /**
     * An argument of plain text that stands nowhere in a line, such as the echo xargs runs when it is given no
     * command.
     */
    public static function plain(string $text): self
    {
        $span = new SourceSpan(0, 0);

        $value = ArgumentValue::of(ArgumentValueType::Literal, $span, Option::fromValue($text));

        return new self($span, [$value]);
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
     * The values of this argument that run commands.
     *
     * @return list<ArgumentValue>
     */
    public function substitutions(): array
    {
        return self::substitutionsOf($this->values);
    }

    /**
     * Whether a value of this argument is quoted.
     */
    public function isQuoted(): bool
    {
        return array_any($this->values, self::isQuotingValue(...));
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
                return None::create();
            }

            array_push($pieces, ...$valuePieces->get());
        }

        return new Some($pieces);
    }

    /**
     * The values among these that run commands, those inside double quotes included.
     *
     * @param  list<ArgumentValue>  $values
     * @return list<ArgumentValue>
     */
    public static function substitutionsOf(array $values): array
    {
        $substitutions = array_map(self::substitutionsOfValue(...), $values);

        return array_merge(...$substitutions);
    }

    /**
     * The values of one value that run commands.
     *
     * @param  ArgumentValue  $value
     * @return list<ArgumentValue>
     */
    private static function substitutionsOfValue(ArgumentValue $value): array
    {
        return $value->substitutions();
    }

    /**
     * Whether the value stands in quotes, so the shell splits nothing in it.
     */
    private static function isQuotingValue(ArgumentValue $value): bool
    {
        return $value->type->isQuoting();
    }
}
