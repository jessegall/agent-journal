<?php

declare(strict_types=1);

namespace Domain\Integrations\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\Option;
use stdClass;

/**
 * JSON of GitHub or of its command line, which keeps an empty record and an empty list apart and is written as it was read.
 */
final class GithubJson extends JournalDto
{
    /**
     * How it is written: with its slashes and characters as they are.
     */
    private const int PLAIN = JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE;

    public function __construct(public readonly mixed $value) {}

    /**
     * The value in the text, and null for a text that holds none.
     */
    public static function read(string $text): self
    {
        return self::from(json_decode($text, flags: JSON_BIGINT_AS_STRING));
    }

    /**
     * The value itself, which is no list of fields to fill in.
     */
    public static function fromValue(mixed $value): self
    {
        return new self($value);
    }

    /**
     * The record it holds; none for anything else.
     *
     * @return Option<stdClass>
     */
    public function record(): Option
    {
        return Option::when($this->value instanceof stdClass, $this->value);
    }

    /**
     * The value with each record in it as an array.
     */
    public function asArrays(): mixed
    {
        if ($this->value instanceof stdClass) {
            return array_map(self::arraysOf(...), get_object_vars($this->value));
        }

        if (is_array($this->value)) {
            return array_map(self::arraysOf(...), $this->value);
        }

        return $this->value;
    }

    /**
     * The value with each record in it as an array.
     */
    private static function arraysOf(mixed $value): mixed
    {
        return new self($value)->asArrays();
    }

    /**
     * It as text again.
     */
    public function text(): string
    {
        return json_encode($this->value, self::PLAIN);
    }
}
