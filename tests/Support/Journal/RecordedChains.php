<?php

declare(strict_types=1);

namespace Tests\Support\Journal;

use App\Engine\Recordings\Data\RecordedMessageData;
use App\Engine\Recordings\Enums\RecordedType;
use App\Engine\Recordings\RecordedValues;
use Illuminate\Support\Str;

/**
 * What led to what: every line under its chain, from the step it began with to itself.
 *
 * A chain names each class with its switches, its choices and how many items its lists hold. Ids, times, texts and
 * numbers are left out, as they differ each time.
 */
final readonly class RecordedChains
{
    /**
     * What stands in the place of a value that differs each time.
     */
    private const string ANY = '…';

    /**
     * @param  array<string, list<RecordedMessageData>>  $chains  the lines of each chain, in their order
     */
    private function __construct(private array $chains) {}

    /**
     * The chains of the lines, or only what the classes with one of the beginnings did in them. A refusal goes with
     * what was refused.
     *
     * @param  list<RecordedMessageData>  $lines
     * @param  list<string>  $beginnings  every class without one
     * @return array<int, self> those of each step, by its number
     */
    public static function byStep(array $lines, array $beginnings = []): array
    {
        $names = [];
        $steps = [];
        $chains = [];
        $isNamed = [];

        foreach ($lines as $line) {
            $cause = $line->cause->getOrElse($line->number);
            $before = $names[$cause] ?? '';

            $steps[$line->number] = $steps[$cause] ?? $line->number;
            $isNamed[$line->number] = $line->type === RecordedType::Refusal
                ? $isNamed[$cause]
                : $beginnings === [] || Str::startsWith($line->class, $beginnings);

            // What is left out leaves no trace in what follows from it.
            if (! $isNamed[$line->number]) {
                $names[$line->number] = $before;

                continue;
            }

            $names[$line->number] = $before === '' ? self::nameOf($line) : "{$before} > ".self::nameOf($line);

            $chains[$steps[$line->number]][$names[$line->number]][] = $line;
        }

        return array_map(static fn (array $ofStep): self => new self($ofStep), $chains);
    }

    /**
     * Those of several steps as one.
     */
    public static function together(self ...$chains): self
    {
        return new self(array_merge_recursive(...array_map(static fn (self $one): array => $one->chains, $chains)));
    }

    /**
     * The chains the other has not, or has less often.
     *
     * @return list<string>
     */
    public function without(self $other): array
    {
        $missing = [];

        foreach ($this->chains as $name => $lines) {
            $times = count($lines) - count($other->chains[$name] ?? []);

            if ($times > 0) {
                $missing[] = $times === 1 ? $name : "{$name} ({$times} times)";
            }
        }

        return $missing;
    }

    /**
     * The id in the other for each id here, found by the place it stands in.
     *
     * @return array<string, string>
     */
    public function idsIn(self $other): array
    {
        $ids = [];

        foreach ($this->chains as $name => $lines) {
            foreach ($lines as $index => $line) {
                $played = $other->chains[$name][$index] ?? $line;

                $ids += self::pairsOf($line->values, $played->values);
            }
        }

        return $ids;
    }

    /**
     * The class of the line with what of its values has to be the same each time.
     */
    private static function nameOf(RecordedMessageData $line): string
    {
        $class = class_basename($line->class);

        if ($line->type === RecordedType::Refusal) {
            return "refused with {$class}";
        }

        $values = json_encode(self::comparable($line->values), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);

        return "{$class} {$values}";
    }

    /**
     * The value without what differs each time.
     */
    private static function comparable(mixed $value): mixed
    {
        if (! is_array($value)) {
            return is_bool($value) || $value === null ? $value : self::ANY;
        }

        // Values may have a field of these names themselves, which then holds more than one text.
        $choice = $value[RecordedValues::CHOICE] ?? null;

        if (is_string($choice)) {
            return Str::afterLast($choice, '\\');
        }

        if (is_string($value[RecordedValues::TIME] ?? null)) {
            return self::ANY;
        }

        $items = array_map(self::comparable(...), $value);
        $isKeyedById = array_any(array_keys($items), static fn (int|string $key): bool => Str::isUlid($key));

        return $isKeyedById ? array_values($items) : $items;
    }

    /**
     * The ids in the recorded value with those that stand in the same places of the played one.
     *
     * @return array<string, string>
     */
    private static function pairsOf(mixed $recorded, mixed $played): array
    {
        if (is_string($recorded) && is_string($played)) {
            $before = RecordedIds::in($recorded);
            $now = RecordedIds::in($played);

            return count($before) === count($now) ? array_combine($before, $now) : [];
        }

        if (! is_array($recorded) || ! is_array($played) || count($recorded) !== count($played)) {
            return [];
        }

        $pairs = [];
        $keys = array_combine(array_keys($recorded), array_keys($played));

        foreach ($keys as $before => $now) {
            $pairs += self::pairsOf((string) $before, (string) $now);
            $pairs += self::pairsOf($recorded[$before], $played[$now]);
        }

        return $pairs;
    }
}
