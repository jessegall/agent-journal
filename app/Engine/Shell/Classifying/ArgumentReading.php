<?php

declare(strict_types=1);

namespace App\Engine\Shell\Classifying;

use App\Engine\Shell\Classifying\Data\ClassificationRuleData;
use App\Engine\Shell\Classifying\Data\KnownOptionData;
use App\Engine\Shell\Classifying\Enums\UnresolvedReason;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * Reads the arguments after a rule's subcommands against the rule: the options seen, the operands counted, and
 * whether a -- ended option reading.
 */
final class ArgumentReading
{
    /**
     * @var list<KnownOptionData>
     */
    private array $seen = [];

    private int $operandCount = 0;

    private bool $isAfterDoubleDash = false;

    public function __construct(
        private readonly ClassificationRuleData $rule,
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
        $text = $this->cursor->text();
        $options = $this->rule->optionsIn($text);

        if ($options === []) {
            return new Some(UnresolvedReason::UnknownOption);
        }

        array_push($this->seen, ...$options);
        $takesValue = end($options)->takesNextArgument($text);
        $this->cursor->advance($takesValue ? 2 : 1);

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
}
