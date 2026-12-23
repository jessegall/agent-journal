<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Attributes\DecodesAnyJson;

/**
 * One JSON line a driver wrote, read by the path to a value inside it.
 */
final readonly class JsonLine
{
    /**
     * The options that write JSON indented, with its slashes and characters as they are.
     */
    private const int READABLE_JSON = JSON_PRETTY_PRINT
        | JSON_UNESCAPED_SLASHES
        | JSON_UNESCAPED_UNICODE
        | JSON_THROW_ON_ERROR;

    /**
     * @param  array<array-key, mixed>  $value
     */
    private function __construct(private array $value) {}

    /**
     * Makes a line from JSON text.
     */
    #[DecodesAnyJson]
    public static function fromText(string $text): self
    {
        $value = json_decode($text, true, flags: JSON_THROW_ON_ERROR);
        $fields = is_array($value) ? $value : [];

        return new self($fields);
    }

    /**
     * The lines of the printed text that hold JSON.
     *
     * @param  string  $printed
     * @return list<self>
     */
    public static function linesOf(string $printed): array
    {
        $lines = array_filter(explode("\n", $printed), json_validate(...));

        return array_map(self::fromText(...), array_values($lines));
    }

    /**
     * Whether the printed text stops in the middle: its last line holds no JSON.
     */
    public static function isCutOff(string $printed): bool
    {
        $lines = array_filter(explode("\n", $printed), static fn (string $line): bool => trim($line) !== '');

        return ! json_validate((string) array_last($lines));
    }

    /**
     * Makes a line from an already decoded value.
     *
     * @param  array<array-key, mixed>  $value
     * @return self
     */
    public static function fromArray(array $value): self
    {
        return new self($value);
    }

    /**
     * The text at this path; none when there is no text there, or one without characters.
     *
     * @param  string  ...$path
     * @return Option<string>
     */
    public function text(string ...$path): Option
    {
        $value = $this->at($path);

        if (is_scalar($value)) {
            return Option::fromValue((string) $value);
        }

        return new None();
    }

    /**
     * The piece of a text at this path as it was written, its spaces kept; none when there is no text there.
     *
     * @param  string  ...$path
     * @return Option<string>
     */
    public function words(string ...$path): Option
    {
        $value = $this->at($path);

        return Option::when(is_string($value), $value);
    }

    /**
     * Whether the value at this path is the text.
     */
    public function isTextAt(string $text, string ...$path): bool
    {
        return $this->text(...$path)->isSameAs(new Some($text));
    }

    /**
     * The whole number at this path; zero when there is none.
     */
    public function number(string ...$path): int
    {
        $value = $this->at($path);

        if (is_int($value)) {
            return $value;
        }

        return 0;
    }

    /**
     * The count at this path; none when it was not measured, which is not the same as zero.
     *
     * @param  string  ...$path
     * @return Option<int>
     */
    public function countAt(string ...$path): Option
    {
        $value = $this->at($path);

        return Option::when(is_int($value) && $value >= 0, $value);
    }

    /**
     * The sum of the counts of the names in the object at this path; none when one of them was not measured.
     *
     * @param  list<string>  $names
     * @param  string  ...$path
     * @return Option<int>
     */
    public function sumAt(array $names, string ...$path): Option
    {
        $sum = 0;

        foreach ($names as $name) {
            $count = $this->countAt(...$path, ...[$name]);

            if ($count->isEmpty()) {
                return new None();
            }

            $sum += $count->get();
        }

        return new Some($sum);
    }

    /**
     * The number at this path, whole or with a part behind the point; zero when there is none.
     */
    public function decimal(string ...$path): float
    {
        $value = $this->at($path);
        $isNumber = is_int($value) || is_float($value);

        if ($isNumber) {
            return (float) $value;
        }

        return 0.0;
    }

    /**
     * The value at this path as indented JSON text; null as JSON when there is none.
     */
    public function jsonText(string ...$path): string
    {
        $value = $this->at($path);

        return json_encode($value, self::READABLE_JSON);
    }

    /**
     * Whether the value at the path is true.
     */
    public function isTrue(string ...$path): bool
    {
        return $this->at($path) === true;
    }

    /**
     * The texts of the list at this path, leaving out any entry that is not a text; none when there is no list.
     *
     * @param  string  ...$path
     * @return list<string>
     */
    public function texts(string ...$path): array
    {
        $value = $this->at($path);

        if (! is_array($value)) {
            return [];
        }

        $texts = array_filter($value, is_string(...));

        return array_values($texts);
    }

    /**
     * The values of the object at this path; none when there is no object there.
     *
     * @param  string  ...$path
     * @return Option<array<array-key, mixed>>
     */
    public function values(string ...$path): Option
    {
        $value = $this->at($path);

        return Option::when(is_array($value), $value);
    }

    /**
     * The names of the values at this path; none when there are no values.
     *
     * @param  string  ...$path
     * @return list<string>
     */
    public function keys(string ...$path): array
    {
        $value = $this->at($path);

        if (! is_array($value)) {
            return [];
        }

        $keys = array_keys($value);

        return array_map(strval(...), $keys);
    }

    /**
     * The list at this path, each entry its own line; none when there is no list.
     *
     * @param  string  ...$path
     * @return list<self>
     */
    public function entries(string ...$path): array
    {
        $value = $this->at($path);

        if (! is_array($value)) {
            return [];
        }

        $arrays = array_filter($value, is_array(...));
        $entries = array_values($arrays);

        return array_map(static fn (array $entry): self => new self($entry), $entries);
    }

    /**
     * Gives the value at the path, or null when the path does not lead anywhere.
     *
     * @param  array<array-key, string>  $path
     * @return mixed
     */
    private function at(array $path): mixed
    {
        $value = $this->value;

        foreach ($path as $key) {
            $isMissing = ! is_array($value) || ! array_key_exists($key, $value);

            if ($isMissing) {
                return null;
            }

            $value = $value[$key];
        }

        return $value;
    }
}
