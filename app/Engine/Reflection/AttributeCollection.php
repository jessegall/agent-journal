<?php

declare(strict_types=1);

namespace App\Engine\Reflection;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Countable;
use Generator;
use IteratorAggregate;
use Override;

/**
 * The attributes of one declaration that match one class, in declaration order. Counting builds nothing, and iterating
 * builds each attribute only when it is reached.
 *
 * @template A of object
 *
 * @implements IteratorAggregate<int, A>
 */
final class AttributeCollection implements Countable, IteratorAggregate
{
    /**
     * @param  list<SelectedAttribute<A>>  $entries
     */
    public function __construct(private readonly array $entries) {}

    /**
     * The first matching attribute, built; the ones after it stay unbuilt.
     *
     * @return Option<A>
     */
    public function first(): Option
    {
        if (! $this->hasEntries()) {
            return None::create();
        }

        return new Some($this->entries[0]->instance());
    }

    /**
     * The number of entries.
     */
    #[Override]
    public function count(): int
    {
        return count($this->entries);
    }

    /**
     * The entries in the order they were declared.
     *
     * @return list<SelectedAttribute<A>>
     */
    public function entries(): array
    {
        return $this->entries;
    }

    /**
     * @return Generator<int, A>
     */
    #[Override]
    public function getIterator(): Generator
    {
        foreach ($this->entries as $entry) {
            yield $entry->instance();
        }
    }

    /**
     * Whether there are any entries.
     *
     * @phpstan-assert-if-true !array{} $this->entries
     *
     * @return bool
     */
    private function hasEntries(): bool
    {
        return $this->entries !== [];
    }
}
