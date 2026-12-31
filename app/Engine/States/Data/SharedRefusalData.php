<?php

declare(strict_types=1);

namespace App\Engine\States\Data;

use App\Engine\Data\JournalData;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Support\Stringable;

/**
 * A refusal that several rules share, told once with what each of them adds to it.
 */
final class SharedRefusalData extends JournalData
{
    /**
     * Stands in the text for what the rules ask for together.
     */
    public const string ITEMS = '<<items>>';

    /**
     * Stands in the text for why, in a few words between brackets; nothing when no rule says why.
     */
    public const string REASONS = '<<reasons>>';

    /**
     * @param  string  $text  the refusal; rules with the same text are told as one
     * @param  list<string>  $items
     * @param  list<string>  $reasons
     */
    public function __construct(
        public readonly string $text,
        public readonly array $items,
        public readonly array $reasons = [],
    ) {}

    /**
     * The refusal with what the other adds, each item and reason once.
     */
    public function joinedWith(self $other): self
    {
        return new self(
            $this->text,
            array_values(array_unique([...$this->items, ...$other->items])),
            array_values(array_unique([...$this->reasons, ...$other->reasons])),
        );
    }

    /**
     * The refusal with the placeholders in its reasons filled in.
     *
     * @param  array<string, string>  $names
     * @return self
     */
    public function naming(array $names): self
    {
        return new self($this->text, $this->items, array_map(strtr(?, $names), $this->reasons));
    }

    /**
     * The refusal as the agent reads it.
     */
    public function told(): string
    {
        $reasons = Str::of(Arr::join($this->reasons, '; '))
            ->whenNotEmpty(static fn (Stringable $given): Stringable => $given->wrap(' (', ')'))
            ->toString();

        return strtr($this->text, [
            self::ITEMS => implode(', ', $this->items),
            self::REASONS => $reasons,
        ]);
    }
}
