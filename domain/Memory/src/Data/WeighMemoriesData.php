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
 * The weight each memory is given, by the memory's number.
 */
final class WeighMemoriesData extends CommandData
{
    /**
     * @param  array<int, int>  $weights
     */
    public function __construct(
        #[Min(1), IntegerValuesBetween(0, 9)]
        public readonly array $weights,
    ) {}

    /**
     * The values, checked by their rules.
     *
     * @param  array<int, int>  $weights
     * @return static
     */
    public static function new(array $weights): static
    {
        return self::validateAndCreate(get_defined_vars());
    }

    /**
     * The weights the tool's arguments list, each with the number of its memory.
     */
    #[Override]
    public static function fromTool(Request $request): static
    {
        return self::validateAndCreate(['weights' => array_column($request->array('memories'), 'weight', 'number')]);
    }

    /**
     * The weight given to the memory of the number; null when it is not weighed.
     *
     * @param  int  $number
     * @return Option<int>
     */
    public function weightOf(int $number): Option
    {
        return Option::fromValue($this->weights[$number] ?? null);
    }

    /**
     * The numbers of the memories weighed.
     *
     * @return list<int>
     */
    public function numbers(): array
    {
        return array_keys($this->weights);
    }
}
