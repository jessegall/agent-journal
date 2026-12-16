<?php

declare(strict_types=1);

namespace App\Engine\Docker\Support\Protobuf;

/**
 * One field of a protobuf message: its number and its value, a number or bytes.
 */
final readonly class ProtobufField
{
    public function __construct(public int $number, private int|string $value) {}

    /**
     * Whether the field has this number.
     */
    public function is(int $number): bool
    {
        return $this->number === $number;
    }

    /**
     * The bytes of the field, or its number written out.
     */
    public function text(): string
    {
        return (string) $this->value;
    }

    /**
     * Whether the field holds the number one, protobuf's true.
     */
    public function isTrue(): bool
    {
        return $this->value === 1;
    }
}
