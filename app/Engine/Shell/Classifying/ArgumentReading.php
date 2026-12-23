<?php

declare(strict_types=1);

namespace App\Engine\Shell\Classifying;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Shell\Classifying\Dto\ClassificationRule;
use App\Engine\Shell\Classifying\Dto\KnownOption;
use App\Engine\Shell\Classifying\Enums\Action;
use App\Engine\Shell\Classifying\Enums\ReadOnlyProof;
use App\Engine\Shell\Classifying\Enums\UnresolvedReason;

/**
 * Reads the arguments after a rule's subcommands against the rule: the options seen, the operands counted, and
 * whether a -- ended option reading.
 */
final class ArgumentReading
{
    /**
     * @var list<KnownOption>
     */
    private array $seen = [];

    private int $operandCount = 0;

    private bool $isAfterDoubleDash = false;

    private bool $hasUnlistedOption = false;

    public function __construct(
        private readonly ClassificationRule $rule,
        private readonly ArgumentCursor $cursor,
    ) {}

    /**
     * Why the arguments do not fit the rule, or none when they fit.
     *
     * @return Option<UnresolvedReason>
     */
    public function refusal(): Option
    {
        while (! $this->cursor->isAtEnd()) {
            $refusal = $this->readArgument();

            if ($refusal->isDefined()) {
                return $refusal;
            }
        }

        return $this->refusalAtEnd();
    }

    /**
     * Reads the argument at the cursor: the -- that ends options, an option or an operand.
     *
     * @return Option<UnresolvedReason>
     */
    private function readArgument(): Option
    {
        if ($this->isAtDoubleDash()) {
            $this->isAfterDoubleDash = true;

            $this->cursor->advance();

            return None::create();
        }

        if ($this->isAtOption()) {
            return $this->readOption();
        }

        return $this->readOperand();
    }

    /**
     * Reads an option and its value, refusing one the rule does not accept.
     *
     * @return Option<UnresolvedReason>
     */
    private function readOption(): Option
    {
        $text = $this->cursor->text()->get();
        $options = $this->rule->optionsIn($text);

        if ($options === []) {
            return $this->readUnlistedOption();
        }

        array_push($this->seen, ...$options);

        $takesValue = end($options)->takesNextArgument($text);
        $count = $takesValue ? 2 : 1;

        $this->cursor->advance($count);

        return None::create();
    }

    /**
     * Passes over an option the rule does not list when the rule accepts those, or refuses it.
     *
     * @return Option<UnresolvedReason>
     */
    private function readUnlistedOption(): Option
    {
        if (! $this->rule->acceptsUnlistedOptions) {
            return new Some(UnresolvedReason::UnknownOption);
        }

        $this->hasUnlistedOption = true;

        $this->cursor->advance();

        return None::create();
    }

    /**
     * Reads an operand, refusing one past the rule's slots.
     *
     * @return Option<UnresolvedReason>
     */
    private function readOperand(): Option
    {
        if (! $this->rule->operands->fitsAnotherAfter($this->operandCount)) {
            return new Some(UnresolvedReason::UnknownSubcommand);
        }

        $this->operandCount++;

        $this->cursor->advance();

        return None::create();
    }

    /**
     * Why the arguments fall short once all are read: too few operands or a required option missing.
     *
     * @return Option<UnresolvedReason>
     */
    private function refusalAtEnd(): Option
    {
        if ($this->rule->operands->isTooFew($this->operandCount)) {
            return new Some(UnresolvedReason::UnknownSubcommand);
        }

        if ($this->rule->missesRequiredOption($this->seen)) {
            return new Some(UnresolvedReason::UnknownOption);
        }

        return None::create();
    }

    /**
     * Whether the argument at the cursor is the -- that ends option reading.
     */
    private function isAtDoubleDash(): bool
    {
        return $this->rule->endsOptionsAtDoubleDash && ! $this->isAfterDoubleDash && $this->cursor->isAt('--');
    }

    /**
     * Whether the argument at the cursor is read as an option.
     */
    private function isAtOption(): bool
    {
        return ! $this->isAfterDoubleDash && $this->cursor->isAtOption();
    }

    /**
     * The actions the command takes: those of the last option read that changes them, or the rule's own.
     *
     * @return list<Action>
     */
    public function actions(): array
    {
        $changing = array_filter($this->seen, self::changesActions(...));

        if ($changing === []) {
            return $this->rule->actions;
        }

        return end($changing)->actions;
    }

    /**
     * How sure it is that the command leaves every file as it is. A rule that is only sure of the options it lists is not
     * for another option, or for an argument only known when the line runs, which may be one.
     */
    public function readOnlyProof(): ReadOnlyProof
    {
        if ($this->rule->onlyReads->is(ReadOnlyProof::WithListedOptions) && ! $this->hasOnlyListedOptions()) {
            return ReadOnlyProof::Unproven;
        }

        return $this->rule->onlyReads;
    }

    /**
     * Whether an option read makes the command's meaning uncertain.
     */
    public function isUncertain(): bool
    {
        return array_any($this->seen, self::makesUncertain(...));
    }

    /**
     * Whether every option of the command is one its rule lists.
     */
    private function hasOnlyListedOptions(): bool
    {
        return ! $this->hasUnlistedOption && $this->cursor->isWrittenOut();
    }

    /**
     * Whether an option changes the command's actions.
     */
    private static function changesActions(KnownOption $option): bool
    {
        return $option->actions !== [];
    }

    /**
     * Whether an option makes the command's meaning uncertain.
     */
    private static function makesUncertain(KnownOption $option): bool
    {
        return $option->isUncertain;
    }
}
