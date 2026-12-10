<?php

declare(strict_types=1);

namespace App\Deprecated\Skills\Data\Conditions;

use App\Deprecated\Skills\Data\Conditions\StoredConditionData;
/**
 * A stored condition that matches by a list of keys, such as grants, profiles, drivers, providers or environments.
 *
 * @deprecated
 */
final class KeyedConditionData extends StoredConditionData
{
    /**
     * @param  list<string>  $keys
     */
    public function __construct(string $type, public readonly int $version, public readonly array $keys)
    {
        $this->type = $type;
    }
}
