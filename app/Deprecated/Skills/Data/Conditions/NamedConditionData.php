<?php

declare(strict_types=1);

namespace App\Deprecated\Skills\Data\Conditions;

use App\Deprecated\Skills\Conditions\NamedSkillCondition;
use App\Deprecated\Skills\Data\Conditions\StoredConditionData;

/**
 * A stored condition a domain registered by its key, with the parameters that domain's own Data reads.
 *
 * @deprecated
 */
final class NamedConditionData extends StoredConditionData
{
    /**
     * @param  array<string, mixed>  $parameters  as the registering domain's parameter Data reads them
     */
    public function __construct(
        public readonly int $version,
        public readonly string $key,
        public readonly array $parameters,
    ) {
        $this->type = NamedSkillCondition::TYPE;
    }
}
