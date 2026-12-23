<?php

declare(strict_types=1);

namespace App\Engine\Shell\Classifying;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Shell\Parsing\Dto\Argument;

/**
 * The arguments of a call with a position, the object a call classifier walks them with.
 */
final class ArgumentCursor
{
    private int $position = 0;

    /**
     * @param  list<Argument>  $arguments
     */
    public function __construct(private readonly array $arguments) {}

    /**
     * Whether every argument is read.
     */
    public function isAtEnd(): bool
    {
        return $this->position >= count($this->arguments);
    }

    /**
     * The text of the argument at the cursor; none when it is missing or only known when the line runs.
     *
     * @return Option<string>
     */
    public function text(): Option
    {
        return $this->textAt($this->position);
    }

    /**
     * Whether an argument whose text is known stands at the cursor.
     */
    public function hasText(): bool
    {
        return $this->text()->isDefined();
    }

    /**
     * Whether the argument at the cursor is one of these texts.
     */
    public function isAt(string ...$texts): bool
    {
        return $this->isTextAt($this->position, $texts);
    }

    /**
     * Whether the argument at the cursor is written as an option: it starts with - and is not - alone.
     */
    public function isAtOption(): bool
    {
        return $this->text()->filter(self::isOptionText(...))->isDefined();
    }

    /**
     * Moves the cursor on by so many arguments.
     */
    public function advance(int $count = 1): void
    {
        $this->position += $count;
    }

    /**
     * The arguments from the cursor on.
     *
     * @return list<Argument>
     */
    public function rest(): array
    {
        return array_slice($this->arguments, $this->position);
    }

    /**
     * Whether the text of every argument is known before the line runs.
     */
    public function isWrittenOut(): bool
    {
        return array_all($this->arguments, static fn (Argument $argument): bool => $argument->literal()->isDefined());
    }

    /**
     * The arguments after the cursor up to the first of these texts, the cursor moved onto that text; none when no
     * argument after the cursor is one of them.
     *
     * @param  string  ...$texts
     * @return Option<list<Argument>>
     */
    public function takeUntil(string ...$texts): Option
    {
        for ($index = $this->position + 1; $index < count($this->arguments); $index++) {
            if ($this->isTextAt($index, $texts)) {
                $taken = array_slice($this->arguments, $this->position + 1, $index - $this->position - 1);

                $this->position = $index;

                return new Some($taken);
            }
        }

        return None::create();
    }

    /**
     * The text of the argument at an index; none when it is missing or only known when the line runs.
     *
     * @param  int  $index
     * @return Option<string>
     */
    private function textAt(int $index): Option
    {
        return Option::fromValue($this->arguments[$index] ?? null)->flatMap(self::literalOf(...));
    }

    /**
     * Whether the argument at an index is one of these texts.
     *
     * @param  int  $index
     * @param  array<string>  $texts
     * @return bool
     */
    private function isTextAt(int $index, array $texts): bool
    {
        return $this->textAt($index)->filter(in_array(?, $texts, true))->isDefined();
    }

    /**
     * Whether a text is written as an option: it starts with - and is not - alone.
     */
    private static function isOptionText(string $text): bool
    {
        return $text !== '-' && str_starts_with($text, '-');
    }

    /**
     * The text an argument stands for, or none.
     *
     * @param  Argument  $argument
     * @return Option<string>
     */
    private static function literalOf(Argument $argument): Option
    {
        return $argument->literal();
    }
}
