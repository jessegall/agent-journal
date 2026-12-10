<?php

declare(strict_types=1);

namespace App\Deprecated\Models\Support\Concerns;

use Override;

/**
 * Remembers which relationships of a record were read, so a loaded relationship nobody used can be found.
 *
 * @deprecated
 */
trait RecordsRelationshipUse
{
    /**
     * @var array<string, true>
     */
    private array $readRelationships = [];

    /**
     * Whether the relationship of this name was read from this record.
     */
    public function hasReadRelationship(string $name): bool
    {
        return array_key_exists($name, $this->readRelationships);
    }

    /**
     * @param  string  $key
     */
    #[Override]
    public function getRelationValue($key): mixed
    {
        $this->readRelationships[$key] = true;

        return parent::getRelationValue($key);
    }

    /**
     * @param  string  $relation
     */
    #[Override]
    public function getRelation($relation): mixed
    {
        $this->readRelationships[$relation] = true;

        return parent::getRelation($relation);
    }
}
