<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Concerns;

use App\Agents\Exceptions\StoredValueInvalid;

/**
 * A stored value that names its format version: CURRENT_VERSION is the one this code reads, STORED_NAME says which
 * value it is in a refusal.
 *
 * @deprecated
 */
trait ValidatesStoredVersion
{
    public function assertCurrentVersion(): static
    {
        if ($this->version !== static::CURRENT_VERSION) {
            throw StoredValueInvalid::forVersion(static::STORED_NAME, $this->version);
        }

        return $this;
    }
}
