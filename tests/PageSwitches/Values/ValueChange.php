<?php

declare(strict_types=1);

namespace Tests\PageSwitches\Values;

/**
 * What one happening changed in a value of a page: the parts that changed, and those that came along as they were. A
 * part is a field by its path, such as header.title, or a whole list, such as cards[].
 */
final class ValueChange
{
    /**
     * What an item of a list goes by, the first of these it has.
     */
    private const array ITEM_NAMES = ['id', 'key', 'reference', 'href', 'name', 'value'];

    /**
     * The bytes of each part that changed; of a list, those of the items that did.
     *
     * @var array<string, int>
     */
    public private(set) array $changed = [];

    /**
     * The bytes of each part that stayed the same; of a list, those of the items that did.
     *
     * @var array<string, int>
     */
    public private(set) array $unchanged = [];

    private function __construct() {}

    /**
     * Compares the value before and after something happened.
     */
    public static function between(mixed $before, mixed $after): self
    {
        $change = new self();
        $change->compare('', $before, $after);

        return $change;
    }

    /**
     * Whether anything in the value changed.
     */
    public function isAny(): bool
    {
        return $this->changed !== [];
    }

    /**
     * How many bytes came along without a change.
     */
    public function bytesUnchanged(): int
    {
        return array_sum($this->unchanged);
    }

    /**
     * Notes the parts below the path, each as changed or not.
     */
    private function compare(string $path, mixed $before, mixed $after): void
    {
        [$before, $after] = [self::shapedLike($before, $after), self::shapedLike($after, $before)];

        if (self::isFields($before) && self::isFields($after)) {
            foreach (array_keys([...$before, ...$after]) as $name) {
                $this->compare(ltrim("{$path}.{$name}", '.'), $before[$name] ?? null, $after[$name] ?? null);
            }

            return;
        }

        if (self::isItems($before) && self::isItems($after)) {
            $this->compareItems("{$path}[]", self::itemsByName($before), self::itemsByName($after));

            return;
        }

        $this->note($path, $before === $after, $after);
    }

    /**
     * Notes which items of the list came, went or changed, and which stayed the same.
     *
     * @param  string  $path
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     */
    private function compareItems(string $path, array $before, array $after): void
    {
        foreach ($after as $name => $item) {
            if (array_key_exists($name, $before)) {
                $this->compareItem($path, $before[$name], $item);
            } else {
                $this->note($path, false, $item);
            }
        }

        foreach (array_diff_key($before, $after) as $gone) {
            $this->note($path, false, null);
        }
    }

    /**
     * Notes how much of an item changed, when it changed at all.
     */
    private function compareItem(string $path, mixed $before, mixed $after): void
    {
        if ($before === $after) {
            $this->note($path, true, $after);

            return;
        }

        $change = self::between($before, $after);
        $this->changed[$path] = ($this->changed[$path] ?? 0) + array_sum($change->changed);
        $this->unchanged[$path] = ($this->unchanged[$path] ?? 0) + array_sum($change->unchanged);
    }

    /**
     * Adds the bytes of the content to the part, among those that changed or those that did not.
     */
    private function note(string $path, bool $isSame, mixed $content): void
    {
        $bytes = strlen((string) json_encode($content));

        if ($isSame) {
            $this->unchanged[$path] = ($this->unchanged[$path] ?? 0) + $bytes;

            return;
        }

        $this->changed[$path] = ($this->changed[$path] ?? 0) + $bytes;
    }

    /**
     * The content, or where nothing stands an empty one with the fields of the other: what comes or goes whole changes
     * in each of its fields.
     */
    private static function shapedLike(mixed $content, mixed $other): mixed
    {
        return match (true) {
            $content !== null && $content !== [] => $content,
            self::isFields($other) => array_fill_keys(array_keys($other), null),
            self::isItems($other) => [],
            default => $content,
        };
    }

    /**
     * Whether the content is an object with fields of its own.
     *
     * @phpstan-assert-if-true array<string, mixed> $content
     */
    private static function isFields(mixed $content): bool
    {
        return is_array($content)
            && ! array_is_list($content)
            && ! self::isById($content)
            && ! self::isCounts($content);
    }

    /**
     * Whether the content is a row of numbers by name, such as how many there are of each status: one part, whatever
     * names it has now.
     *
     * @param  array<array-key, mixed>  $content
     * @return bool
     */
    private static function isCounts(array $content): bool
    {
        return array_all($content, is_int(?));
    }

    /**
     * Whether the content is a list of objects, or of anything by the id of its record. An empty list is one too.
     *
     * @phpstan-assert-if-true array<array-key, mixed> $content
     */
    private static function isItems(mixed $content): bool
    {
        return is_array($content)
            && (self::isById($content) || array_is_list($content) && array_all($content, is_array(?)));
    }

    /**
     * Whether the keys are the ids of records.
     *
     * @param  array<array-key, mixed>  $content
     * @return bool
     */
    private static function isById(array $content): bool
    {
        return $content !== []
            && array_all(array_keys($content), static fn (int|string $key): bool => strlen((string) $key) === 26);
    }

    /**
     * The items by what each goes by, or else by their place.
     *
     * @param  array<array-key, mixed>  $items
     * @return array<string, mixed>
     */
    private static function itemsByName(array $items): array
    {
        $byName = [];

        foreach ($items as $place => $item) {
            $name = array_find(self::ITEM_NAMES, static fn (string $name): bool => is_scalar($item[$name] ?? null));
            $byName[$name === null ? "#{$place}" : "{$name}:{$item[$name]}"] = $item;
        }

        return $byName;
    }
}
