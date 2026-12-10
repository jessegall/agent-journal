<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Data;

use App\Agents\Dtos\AgentText;
use App\Deprecated\Processes\Dtos\Word;
use App\Deprecated\Shell\Dtos\UnresolvedFact;
use App\Deprecated\Shell\Enums\OperandType;
use App\Deprecated\Shell\Enums\UnresolvedType;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use App\Deprecated\Shell\Data\OptionGrammar;

/**
 * The words a declared command accepts after its program and subcommands: its options, its operand slots, and
 * whether -- ends the options. A word the grammar does not accept is reported as unresolved, never passed over.
 *
 * @deprecated
 */
#[MapName(SnakeCaseMapper::class)]
final class ArgumentGrammar extends Data
{
    /**
     * @param  list<OptionGrammar>  $options
     * @param  list<OperandType>  $operands  the operand slots in order
     */
    public function __construct(
        #[DataCollectionOf(OptionGrammar::class)]
        public readonly array $options,
        public readonly array $operands,
        public readonly bool $repeatsLastOperand,
        public readonly bool $endsOptionsAtDoubleDash,
        public readonly bool $acceptsNumericOptions = false,
        public readonly int $minimumOperands = 0,
    ) {}

    public static function none(): self
    {
        return new self([], [], false, false);
    }

    /**
     * A grammar of optional flags only, such as git branch --list.
     *
     * @param  list<string>  $flags
     */
    public static function options(array $flags): self
    {
        return new self(array_map(fn (string $flag) => OptionGrammar::flag($flag), $flags), [], false, false);
    }

    /**
     * A grammar that requires one option followed by its operands, such as git branch -D <branch>.
     */
    public static function optionWithOperands(string $option, OperandType ...$operands): self
    {
        return new self([OptionGrammar::flag($option)->required()], array_values($operands), false, false);
    }

    public static function operands(OperandType ...$operands): self
    {
        return new self([], array_values($operands), false, false);
    }

    public function withOptions(OptionGrammar ...$options): self
    {
        return clone ($this, ['options' => [...$this->options, ...array_values($options)]]);
    }

    public function withOperands(OperandType ...$operands): self
    {
        return clone ($this, ['operands' => [...$this->operands, ...array_values($operands)]]);
    }

    /**
     * Accepts any number of operands of the last slot's type, as cat accepts many paths.
     */
    public function repeating(): self
    {
        return clone ($this, ['repeatsLastOperand' => true]);
    }

    public function endingOptionsAtDoubleDash(): self
    {
        return clone ($this, ['endsOptionsAtDoubleDash' => true]);
    }

    /**
     * Requires at least one operand, as git branch topic requires the new branch's name.
     */
    public function requiringAnOperand(): self
    {
        return clone ($this, ['minimumOperands' => 1]);
    }

    /**
     * Accepts a count written as an option, as head -20 and tail -5 take it.
     */
    public function acceptingNumericOptions(): self
    {
        return clone ($this, ['acceptsNumericOptions' => true]);
    }

    /**
     * What the grammar does not accept in these words; an empty list means the words match.
     *
     * @param  list<Word>  $words
     * @return list<UnresolvedFact>
     */
    public function validateWords(array $words, int $node): array
    {
        return $this->unresolvedArguments($words, $node);
    }

    /**
     * Whether no command line can match both grammars: one requires an option the other does not accept, or more
     * operands than the other takes.
     */
    public function isDisjointFrom(self $other): bool
    {
        return $this->requiresOptionUnknownTo($other) || $other->requiresOptionUnknownTo($this)
            || $this->minimumOperands > $other->maximumOperands() || $other->minimumOperands > $this->maximumOperands();
    }

    /**
     * The most operands the grammar accepts; a repeating last slot accepts any number.
     */
    private function maximumOperands(): int|float
    {
        if ($this->hasRepeatingOperand()) {
            return INF;
        }

        return count($this->operands);
    }

    private function requiresOptionUnknownTo(self $other): bool
    {
        return array_any(
            $this->options,
            fn (OptionGrammar $option) => $option->isRequired && ! $other->knowsOption($option),
        );
    }

    private function knowsOption(OptionGrammar $option): bool
    {
        return array_any($this->options, fn (OptionGrammar $known) => $known->sharesNameWith($option));
    }

    private function isOptionWord(string|null $text = null): bool
    {
        return $text !== null && $text !== '-' && str_starts_with($text, '-');
    }

    /**
     * The options a word holds: one option by name, a numeric count, a short option with its value attached (-n10), or
     * a cluster of short flags (-la) where only the last may take the next word as its value. None when any segment of
     * the word is undeclared.
     *
     * @return list<OptionGrammar>
     */
    private function optionsIn(string $text): array
    {
        $options = array_filter(
            $this->options,
            fn (OptionGrammar $option) => $option->matches($text),
        );

        $named = array_values($options);

        if ($this->hasNamedArguments($named)) {
            return [$named[0]];
        }

        if ($this->isAcceptedNumericOption($text)) {
            return [OptionGrammar::flag($text)];
        }

        if ($this->isOptionBundle($text)) {
            return [];
        }

        $first = $this->shortOption($text[1]);

        if ($this->hasValueTakingOption($first)) {
            return $first;
        }

        return $this->combinedFlagsOf(substr($text, 1));
    }

    /**
     * @return list<OptionGrammar>
     */
    private function combinedFlagsOf(string $letters): array
    {
        $options = [];

        foreach (str_split($letters) as $position => $letter) {
            $option = $this->shortOption($letter);

            if ($this->hasInvalidCombinedOption($option, $position, $letters)) {
                return [];
            }

            $options[] = $option[0];
        }

        return $options;
    }

    /**
     * @return list<OptionGrammar>
     */
    private function shortOption(string $letter): array
    {
        $options = array_filter(
            $this->options,
            fn (OptionGrammar $option) => in_array("-{$letter}", $option->names, true),
        );

        return array_values($options);
    }

    /**
     * Whether the last operand slot repeats, so any number of operands is accepted.
     */
    private function hasRepeatingOperand(): bool
    {
        return $this->repeatsLastOperand && $this->operands !== [];
    }

    /**
     * @param  list<OptionGrammar>  $seen
     * @return list<UnresolvedFact>
     */
    private function missingRequired(array $seen, int $node): array
    {
        $missing = array_filter(
            $this->options,
            fn (OptionGrammar $option) => $option->isRequired && ! in_array($option, $seen, true),
        );

        $facts = array_map(fn (OptionGrammar $option) => self::requiredOptionFact($option, $node), $missing);

        return array_values($facts);
    }

    private static function requiredOptionFact(OptionGrammar $option, int $node): UnresolvedFact
    {
        $text = AgentText::of('core.shell.option_required', ['option' => $option->names[0]]);

        return new UnresolvedFact(UnresolvedType::UnknownOption, $node, $text);
    }

    private function problem(string|null $text = null): AgentText
    {
        if ($text === null) {
            return AgentText::of('core.shell.operand_with_expansion');
        }

        return AgentText::of('core.shell.operand_refused', ['word' => $text]);
    }

    /**
     * @param  list<Word>  $words
     * @return list<UnresolvedFact>
     */
    private function unresolvedArguments(array $words, int $node): array
    {
        $seen = [];
        $operandCount = 0;
        $afterDoubleDash = false;

        for ($index = 0; $index < count($words); $index++) {
            $text = $words[$index]->literal();

            if ($this->endsOptionParsing($afterDoubleDash, $text)) {
                $afterDoubleDash = true;

                continue;
            }

            if ($this->isOptionBeforeTerminator($afterDoubleDash, $text)) {
                $options = $this->optionsIn((string) $text);

                $hasOptions = $options !== [];

                if (! $hasOptions) {
                    $problem = AgentText::of('core.shell.option_undeclared', ['option' => $text]);

                    return [new UnresolvedFact(UnresolvedType::UnknownOption, $node, $problem)];
                }

                $seen = [
                    ...$seen,
                    ...$options,
                ];

                $last = $options[array_key_last($options)];
                $index += $last->takesNextWord((string) $text) ? 1 : 0;

                continue;
            }

            if ($this->hasTooManyOperands($operandCount)) {
                $problem = $this->problem($text);

                return [new UnresolvedFact(UnresolvedType::UnknownSubcommand, $node, $problem)];
            }

            $operandCount++;
        }

        if ($this->hasTooFewOperands($operandCount)) {
            $problem = AgentText::of('core.shell.operands_required', ['count' => $this->minimumOperands]);

            return [new UnresolvedFact(UnresolvedType::UnknownSubcommand, $node, $problem)];
        }

        return $this->missingRequired($seen, $node);
    }

    /** @phpstan-assert-if-true !array{} $named */
    private function hasNamedArguments(mixed $named): bool
    {
        return $named !== [];
    }

    private function isOptionBundle(string $text): bool
    {
        return preg_match('/^-[A-Za-z0-9]{2,}$/', $text) !== 1;
    }

    private function isAcceptedNumericOption(string $text): bool
    {
        return $this->acceptsNumericOptions && preg_match('/^-[0-9]+$/', $text) === 1;
    }

    /**
     * @param  array<array-key, mixed>  $first
     *
     * @phpstan-assert-if-true !=array{} $first
     */
    private function hasValueTakingOption(array $first): bool
    {
        return $first !== [] && $first[0]->takesValue();
    }

    private function hasTooManyOperands(int $count): bool
    {
        return $count >= count($this->operands) && ! $this->hasRepeatingOperand();
    }

    /**
     * @param  list<OptionGrammar>  $option
     *
     * @phpstan-assert-if-false =non-empty-list<OptionGrammar> $option
     */
    private function hasInvalidCombinedOption(array $option, int $position, string $letters): bool
    {
        return $option === [] || ($option[0]->takesValue() && $position < strlen($letters) - 1);
    }

    private function endsOptionParsing(bool $isAfterDoubleDash, string|null $text = null): bool
    {
        return $this->endsOptionsAtDoubleDash && ! $isAfterDoubleDash && $text === '--';
    }

    private function isOptionBeforeTerminator(bool $isAfterDoubleDash, string|null $text = null): bool
    {
        return ! $isAfterDoubleDash && $this->isOptionWord($text);
    }

    private function hasTooFewOperands(int $count): bool
    {
        return $count < $this->minimumOperands;
    }
}
