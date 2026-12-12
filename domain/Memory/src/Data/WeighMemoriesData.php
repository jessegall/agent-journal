<?php

declare(strict_types=1);

namespace Domain\Memory\Data;

use App\Engine\Data\JournalData;
use App\Engine\Records\Attributes\IntegerValuesBetween;
use Spatie\LaravelData\Attributes\Validation\Min;

/**
 * The weight each memory is given, by the memory's id.
 */
final class WeighMemoriesData extends JournalData
{
    /**
     * @param  array<string, int>  $weights
     */
    public function __construct(
        #[Min(1), IntegerValuesBetween(0, 9)]
        public readonly array $weights,
    ) {}

    /**
     * The weight given to the memory; null when it is not weighed.
     */
    public function weightOf(string $memoryId): int|null
    {
        return $this->weights[$memoryId] ?? null;
    }
}
