<?php

declare(strict_types=1);

namespace App\Engine\Docker\Support\Protobuf;

use App\Engine\Docker\Exceptions\ImageBuildFailed;

/**
 * Reads the fields of a protobuf message from its bytes, from the first to the last; fixed-size fields are skipped.
 */
final class ProtobufReader
{
    private int $position = 0;

    private function __construct(private readonly string $bytes) {}

    /**
     * The fields of the message with these bytes.
     *
     * @param  string  $bytes
     * @return list<ProtobufField>
     *
     * @throws ImageBuildFailed when the bytes are no protobuf message
     */
    public static function fieldsOf(string $bytes): array
    {
        $reader = new self($bytes);
        $fields = [];

        while ($reader->hasMore()) {
            $key = $reader->varint();
            $number = $key >> 3;
            $type = WireType::tryFrom($key & 7) ?? throw ImageBuildFailed::unreadableTrace();

            $fields = [
                ...$fields,
                ...$reader->fieldOf($number, $type),
            ];
        }

        return $fields;
    }

    /**
     * Whether bytes are left to read.
     */
    private function hasMore(): bool
    {
        return $this->position < strlen($this->bytes);
    }

    /**
     * The field of the number written in the type, or none for a fixed-size field, which is skipped.
     *
     * @param  int  $number
     * @param  WireType  $type
     * @return list<ProtobufField>
     */
    private function fieldOf(int $number, WireType $type): array
    {
        return match ($type) {
            WireType::Varint => [
                new ProtobufField($number, $this->varint()),
            ],
            WireType::LengthDelimited => [
                new ProtobufField($number, $this->lengthDelimited()),
            ],
            WireType::Fixed64 => $this->skipped(8),
            WireType::Fixed32 => $this->skipped(4),
        };
    }

    /**
     * The number written in base 128 at the position, which moves past it.
     */
    private function varint(): int
    {
        $value = 0;
        $shift = 0;

        do {
            $byte = ord($this->byte());
            $value |= ($byte & 0x7F) << $shift;
            $shift += 7;
        } while ($byte >= 0x80);

        return $value;
    }

    /**
     * The byte at the position, which moves past it.
     *
     * @return string
     *
     * @throws ImageBuildFailed when the message ends first
     */
    private function byte(): string
    {
        $byte = $this->bytes[$this->position] ?? throw ImageBuildFailed::unreadableTrace();

        $this->position++;

        return $byte;
    }

    /**
     * The bytes with their length before them, which the position moves past.
     */
    private function lengthDelimited(): string
    {
        $length = $this->varint();
        $bytes = substr($this->bytes, $this->position, $length);

        $this->position += $length;

        return $bytes;
    }

    /**
     * Moves the position past a field of this many bytes.
     *
     * @param  int  $length
     * @return list<ProtobufField>
     */
    private function skipped(int $length): array
    {
        $this->position += $length;

        return [];
    }
}
