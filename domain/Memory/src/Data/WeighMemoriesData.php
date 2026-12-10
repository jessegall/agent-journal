<?php

declare(strict_types=1);

namespace Domain\Memory\Data;

use Spatie\LaravelData\Data;

/**
 * The weight each memory is given, by the memory's id.
 */
final class WeighMemoriesData extends Data
{
    /**
     * @param  array<string, int>  $weights
     */
    public function __construct(public readonly array $weights) {}

    /**
     * The rules every weight follows.
     *
     * @return array<string, list<string>>
     */
    public static function rules(): array
    {
        return [
            'weights' => ['required', 'array', 'min:1'],
            'weights.*' => ['integer', 'between:0,9'],
        ];
    }

    /**
     * The weight given to the memory; null when it is not weighed.
     */
    public function weightOf(string $memoryId): int|null
    {
        return $this->weights[$memoryId] ?? null;
    }
}
