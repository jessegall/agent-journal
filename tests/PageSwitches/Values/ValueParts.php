<?php

declare(strict_types=1);

namespace Tests\PageSwitches\Values;

/**
 * Finds the values that hide in one value of a page: the parts that always change together belong together, and each
 * such group should be a value of its own. A part that nothing changes should come once.
 */
final class ValueParts
{
    /**
     * What changed the value, by what happened.
     *
     * @var array<string, ValueChange>
     */
    private array $changes = [];

    /**
     * The parts that are the same for every record looked at.
     *
     * @var array<string, true>
     */
    private array $same = [];

    /**
     * The parts that differ from one record to another.
     *
     * @var array<string, true>
     */
    private array $different = [];

    /**
     * Adds what the happening changed in the value.
     */
    public function add(string $happening, ValueChange $change): void
    {
        if ($change->isAny()) {
            $this->changes[$happening] = $change;
        }
    }

    /**
     * Notes which parts another record has too, by what differs between the two.
     */
    public function compareWithOther(ValueChange $difference): void
    {
        $this->same += array_fill_keys(array_keys($difference->unchanged), true);
        $this->different += array_fill_keys(array_keys($difference->changed), true);
    }

    /**
     * The parts that are the same for every record.
     *
     * @return list<string>
     */
    public function sameElsewhere(): array
    {
        return array_keys(array_diff_key($this->same, $this->different));
    }

    /**
     * What each happening changed and left as it was, by the bytes of the parts.
     *
     * @return array<string, array{changed: array<string, int>, unchanged: array<string, int>}>
     */
    public function seen(): array
    {
        return array_map(
            static fn (ValueChange $change): array => [
                'changed' => $change->changed,
                'unchanged' => $change->unchanged,
            ],
            $this->changes,
        );
    }

    /**
     * The most bytes that came along unchanged with one happening.
     */
    public function mostUnchangedBytes(): int
    {
        $bytes = array_map(static fn (ValueChange $change): int => $change->bytesUnchanged(), $this->changes);

        return max([0, ...$bytes]);
    }

    /**
     * Whether it is several values in one: some of its parts never change together, or more than this many bytes come
     * along unchanged.
     */
    public function isSeveral(int $mostUnchangedBytes): bool
    {
        return $this->hasSeparateParts() || $this->mostUnchangedBytes() > $mostUnchangedBytes;
    }

    /**
     * What hides in the value, as a finding: how many values it is, and each of them in a line of its own.
     */
    public function describe(string $name, int $mostUnchangedBytes): string
    {
        $parts = $this->parts();
        $lines = array_map(static fn (ValuePart $part): string => $part->describe($mostUnchangedBytes), $parts);
        $bytes = $this->mostUnchangedBytes();
        $what = count($parts) === 1 ? 'comes whole for a part of it' : sprintf('is %d values in one', count($parts));
        $title = sprintf('%s %s, up to %d bytes for nothing:', $name, $what, $bytes);

        return implode("\n", [$title, ...$lines]);
    }

    /**
     * The values that hide in this one, those that change first and the biggest of them on top.
     *
     * @return list<ValuePart>
     */
    public function parts(): array
    {
        $bytes = $this->bytesByName();
        $same = array_fill_keys($this->sameElsewhere(), true);
        $groups = [];

        foreach (array_keys($bytes) as $name) {
            $happenings = $this->happeningsOf($name);
            $key = $happenings === [] ? (isset($same[$name]) ? 'same' : 'still') : implode('|', $happenings);

            $groups[$key][] = $name;
        }

        $parts = array_map(fn (array $names): ValuePart => new ValuePart(
            $this->shortest($names),
            array_sum(array_intersect_key($bytes, array_flip($names))),
            $this->happeningsOf($names[0]),
            $this->mostUnchangedOf($names),
            isset($same[$names[0]]),
        ), array_values($groups));

        usort($parts, static fn (ValuePart $one, ValuePart $other): int => [$one->happenings === [], $other->bytes]
            <=> [$other->happenings === [], $one->bytes]);

        return $parts;
    }

    /**
     * Whether parts stand beside each other that never change together. Those that never stand in the value at the same
     * time, as the pages of a layout fill it in differently, are left alone.
     */
    private function hasSeparateParts(): bool
    {
        $sets = $this->partsThatChangeTogether();

        return array_any($sets, fn (array $set): bool => array_any(
            $this->changes,
            static fn (ValueChange $change): bool => array_intersect_key($change->changed, $set) !== []
                && array_any($sets, static fn (array $other): bool => $other !== $set
                    && array_intersect_key($change->unchanged, $other) !== []),
        ));
    }

    /**
     * The parts that change at all, in sets that share no happening.
     *
     * @return list<array<string, int>>
     */
    private function partsThatChangeTogether(): array
    {
        $sets = [];

        foreach ($this->changes as $change) {
            $names = $change->changed;
            $joined = array_filter($sets, static fn (array $set): bool => array_intersect_key($set, $names) !== []);
            $sets = [...array_diff_key($sets, $joined), array_merge($names, ...array_values($joined))];
        }

        return $sets;
    }

    /**
     * The most bytes of these parts that came along unchanged while something else in them changed, such as the other
     * items of a list.
     *
     * @param  list<string>  $names
     * @return int
     */
    private function mostUnchangedOf(array $names): int
    {
        $names = array_flip($names);
        $bytes = [0];

        foreach ($this->changes as $change) {
            if (array_intersect_key($change->changed, $names) !== []) {
                $bytes[] = array_sum(array_intersect_key($change->unchanged, $names));
            }
        }

        return max($bytes);
    }

    /**
     * What changed the part.
     *
     * @param  string  $name
     * @return list<string>
     */
    private function happeningsOf(string $name): array
    {
        return array_keys(array_filter(
            $this->changes,
            static fn (ValueChange $change): bool => isset($change->changed[$name]),
        ));
    }

    /**
     * The most bytes each part took.
     *
     * @return array<string, int>
     */
    private function bytesByName(): array
    {
        $bytes = [];

        foreach ($this->changes as $change) {
            foreach ([...array_keys($change->changed), ...array_keys($change->unchanged)] as $part) {
                $taken = ($change->changed[$part] ?? 0) + ($change->unchanged[$part] ?? 0);
                $bytes[$part] = max($bytes[$part] ?? 0, $taken);
            }
        }

        return $bytes;
    }

    /**
     * The parts by the highest name that holds only parts of the group, such as header in place of header.title.
     *
     * @param  list<string>  $parts
     * @return list<string>
     */
    private function shortest(array $parts): array
    {
        $others = array_diff(array_keys($this->bytesByName()), $parts);
        $short = [];

        foreach ($parts as $part) {
            $names = explode('.', $part);
            $name = '';

            foreach ($names as $next) {
                $name = ltrim("{$name}.{$next}", '.');

                if (! array_any($others, static fn (string $other): bool => str_starts_with("{$other}.", "{$name}."))) {
                    break;
                }
            }

            $short[$name] = $name;
        }

        return array_values($short);
    }
}
