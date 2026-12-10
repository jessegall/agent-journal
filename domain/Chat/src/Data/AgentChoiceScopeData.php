<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * @deprecated
 */
#[TypeScript]
final class AgentChoiceScopeData extends Data
{
    public function __construct(
        public readonly string $viewer,
        public readonly string $search,
        public readonly string $filter,
        public readonly bool $showsRetired,
    ) {}
}
