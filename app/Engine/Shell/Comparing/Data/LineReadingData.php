<?php

declare(strict_types=1);

namespace App\Engine\Shell\Comparing\Data;

use App\Engine\Data\JournalData;
use Illuminate\Support\Arr;

/**
 * How a line was read: its commands, what they do and how the line runs inside the wrapper.
 */
final class LineReadingData extends JournalData
{
    /**
     * The value that says how long the reading took, which two readings never share.
     */
    private const string TIME = 'microseconds';

    /**
     * @param  string  $outcome  how far it could be read
     * @param  list<SegmentReadingData>  $segments
     * @param  list<string>  $actions
     * @param  bool  $isKnown
     * @param  bool  $isReadOnly
     * @param  string  $wrapped  the line as it runs, with the number of each wrapped command where its id comes
     * @param  int  $microseconds  how long the reading took
     */
    public function __construct(
        public readonly string $outcome,
        public readonly array $segments,
        public readonly array $actions,
        public readonly bool $isKnown,
        public readonly bool $isReadOnly,
        public readonly string $wrapped,
        public readonly int $microseconds,
    ) {}

    /**
     * The names of the values in which this reading differs from the second, such as segments.0.does.actions.0.
     *
     * @param  self  $second
     * @return list<string>
     */
    public function differencesFrom(self $second): array
    {
        $values = $this->comparedValues();
        $secondValues = $second->comparedValues();
        $names = array_keys([...$values, ...$secondValues]);

        $differing = array_filter(
            $names,
            static fn (string $name): bool => ($values[$name] ?? null) !== ($secondValues[$name] ?? null),
        );

        return array_values($differing);
    }

    /**
     * Every value that has to be the same in two readings of one line, by its name.
     *
     * @return array<string, mixed>
     */
    private function comparedValues(): array
    {
        $values = Arr::except($this->toArray(), self::TIME);

        return Arr::dot($values);
    }
}
