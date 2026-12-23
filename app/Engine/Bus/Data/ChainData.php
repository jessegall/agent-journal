<?php

declare(strict_types=1);

namespace App\Engine\Bus\Data;

use App\Engine\Data\JournalData;

/**
 * What led to something the journal did by itself: where the chain started, who took part in it and how long it is.
 */
final class ChainData extends JournalData
{
    /**
     * The longest a chain gets before nothing goes on from it.
     */
    public const int LIMIT = 10;

    /**
     * @param  string  $root  the id of what the chain started with
     * @param  list<string>  $steps  the records that took part in it, each once, such as automation:01J...
     * @param  int  $depth  how many steps followed each other
     */
    public function __construct(
        public readonly string $root,
        public readonly array $steps,
        public readonly int $depth,
    ) {}

    /**
     * A chain that starts with the record's work.
     */
    public static function startedBy(string $root, string $step): self
    {
        return new self($root, [$step], 1);
    }

    /**
     * The chain after the record's work.
     */
    public function followedBy(string $step): self
    {
        return new self($this->root, self::unique([...$this->steps, $step]), $this->depth + 1);
    }

    /**
     * The chain after a step of something that may take part in it more than once.
     */
    public function deeper(): self
    {
        return new self($this->root, $this->steps, $this->depth + 1);
    }

    /**
     * The one chain of what both led to: everyone who took part in either, and as long as the longer one.
     */
    public function joinedWith(self $other): self
    {
        $steps = self::unique([...$this->steps, ...$other->steps]);

        return new self($this->root, $steps, max($this->depth, $other->depth));
    }

    /**
     * Whether the record took part in the chain.
     */
    public function holds(string $step): bool
    {
        return in_array($step, $this->steps, true);
    }

    /**
     * Whether the chain is as long as a chain may get.
     */
    public function isAtLimit(): bool
    {
        return $this->depth >= self::LIMIT;
    }

    /**
     * Each step once, in their order.
     *
     * @param  list<string>  $steps
     * @return list<string>
     */
    private static function unique(array $steps): array
    {
        return array_values(array_unique($steps));
    }
}
