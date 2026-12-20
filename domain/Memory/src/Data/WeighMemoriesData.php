<?php

declare(strict_types=1);

namespace Domain\Memory\Data;

use App\Engine\Data\CommandData;
use App\Engine\Options\Option;
use App\Engine\Records\Attributes\IntegerValuesBetween;
use Laravel\Mcp\Request;
use Override;
use Spatie\LaravelData\Attributes\Validation\Min;

/**
 * The weight each memory is given, by the memory's id.
 */
final class WeighMemoriesData extends CommandData
{
    /**
     * @param  array<string, int>  $weights
     */
    public function __construct(
        #[Min(1), IntegerValuesBetween(0, 9)]
        public readonly array $weights,
    ) {}

    /**
     * The values, checked by their rules.
     *
     * @param  array<string, int>  $weights
     * @return static
     */
    public static function new(array $weights): static
    {
        return self::validateAndCreate(get_defined_vars());
    }

    /**
     * The weights the tool's arguments list, each with the id of its memory.
     */
    #[Override]
    public static function fromTool(Request $request): static
    {
        return self::validateAndCreate(['weights' => array_column($request->array('memories'), 'weight', 'memory')]);
    }

    /**
     * The weight given to the memory; none when it is not weighed.
     *
     * @param  string  $memoryId
     * @return Option<int>
     */
    public function weightOf(string $memoryId): Option
    {
        return Option::fromArraysValue($this->weights, $memoryId);
    }

    /**
     * The ids of the memories weighed.
     *
     * @return list<string>
     */
    public function memoryIds(): array
    {
        return array_keys($this->weights);
    }
}
