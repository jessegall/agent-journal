<?php

declare(strict_types=1);

namespace App\Connections\Integrations\Values;

use App\Connections\Exceptions\IntegrationExchangeFailed;
use App\Connections\Integrations\Enums\ValueType;

/**
 * A provider's decoded JSON answer, read only by the JSON pointers a module declared.
 */
final readonly class JsonAnswer
{
    public function __construct(private mixed $answer) {}

    /**
     * The text or number at the pointer, or an empty text when the answer holds none there.
     */
    public function textAt(string $pointer): string
    {
        $value = $this->valueAt($pointer);

        if (is_string($value) || is_int($value)) {
            return (string) $value;
        }

        return '';
    }

    /**
     * The value at the pointer, of the declared type; an answer of another shape is refused.
     */
    public function typedAt(string $pointer, ValueType $type, string $name): string|int|bool
    {
        $value = $this->valueAt($pointer);

        if (! $type->accepts($value)) {
            throw IntegrationExchangeFailed::unexpectedAnswer($name);
        }

        /**
         * @var string|int|bool $value
         */
        return $value;
    }

    /**
     * The answers of the list at the pointer (the whole answer for an empty one), at most the given number; an answer
     * with no list there is refused.
     *
     * @return list<self>
     */
    public function items(int $limit, string $name, string $pointer): array
    {
        $items = $this->valueAt($pointer);

        if (! is_array($items) || ! array_is_list($items)) {
            throw IntegrationExchangeFailed::unexpectedAnswer($name);
        }

        return array_map(fn (mixed $item) => new self($item), array_slice($items, 0, $limit));
    }

    private function valueAt(string $pointer): mixed
    {
        $value = $this->answer;

        foreach (array_slice(explode('/', $pointer), 1) as $segment) {
            $key = str_replace(['~1', '~0'], ['/', '~'], $segment);

            if (! is_array($value) || ! array_key_exists($key, $value)) {
                return null;
            }

            $value = $value[$key];
        }

        return $value;
    }
}
