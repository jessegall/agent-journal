<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The agents one agent dispatched, oldest first.
 *
 * @deprecated
 */
#[TypeScript]
final class SubagentsData extends Data
{
    /**
     * @param  list<SubagentData>  $children
     */
    public function __construct(
        #[DataCollectionOf(SubagentData::class)]
        public readonly array $children,
    ) {}

    public static function noSubagents(): self
    {
        return self::from(['children' => []]);
    }
}
