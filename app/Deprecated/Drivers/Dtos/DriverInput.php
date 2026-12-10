<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Dtos;

use Spatie\LaravelData\Dto;

/**
 * One line written to a kept provider's stdin, without its line break.
 *
 * @deprecated
 */
final class DriverInput extends Dto
{
    public function __construct(public readonly string $line) {}

    /**
     * The line of this value, encoded as JSON.
     *
     * @param  array<string, mixed>  $value
     */
    public static function json(array $value): self
    {
        $line = json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        return new self($line);
    }
}
