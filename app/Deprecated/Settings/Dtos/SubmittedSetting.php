<?php

declare(strict_types=1);

namespace App\Deprecated\Settings\Dtos;

use Spatie\LaravelData\Dto;

/**
 * One setting's value as the settings page sent it: its key and the text of the value.
 *
 * @deprecated
 */
final class SubmittedSetting extends Dto
{
    public function __construct(public readonly string $key, public readonly string $text) {}

    /**
     * Each setting of a form, from its values by setting key.
     *
     * @param  array<array-key, mixed>  $values
     * @return list<self>
     */
    public static function listOf(array $values): array
    {
        $keys = array_keys($values);
        $names = array_map(strval(...), $keys);

        return array_map(self::submitted(...), $names, $values);
    }

    private static function submitted(string $key, mixed $value): self
    {
        return new self($key, strval($value));
    }
}
