<?php

declare(strict_types=1);

namespace App\Deprecated\Bus\Dtos;

use App\Deprecated\Shell\Data\OptionGrammar;
use App\Deprecated\Shell\Data\ShellClassSet;
use Spatie\LaravelData\Dto;

/**
 * A program that runs another command, such as env, sudo or timeout: its own options,
 * the classes it adds by itself, how many operands it takes before the child, and whether NAME=value words come first.
 * The child is classified as a command of its own and its classes are added to the wrapper's.
 *
 * @deprecated
 */
final class WrapperRule extends Dto
{
    /**
     * @param  list<OptionGrammar>  $options
     */
    public function __construct(
        public readonly string $family,
        public readonly array $options,
        public readonly ShellClassSet $classes,
        public readonly int $leadingOperands = 0,
        public readonly bool $takesAssignments = false,
    ) {}

    /**
     * The option the word is, or none when the wrapper does not declare it.
     *
     * @return list<OptionGrammar>
     */
    public function optionFor(string $word): array
    {
        $matches = array_filter($this->options, fn (OptionGrammar $option) => $option->matches($word));

        return array_values($matches);
    }
}
