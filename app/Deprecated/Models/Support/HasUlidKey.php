<?php

declare(strict_types=1);

namespace App\Deprecated\Models\Support;

use App\Deprecated\Models\Support\Contracts\Identifiable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;

/**
 * A model keyed by a ULID: its key is always a string, made the first time it is asked for when the row is new.
 *
 * @phpstan-require-implements Identifiable
 *
 * @deprecated
 */
trait HasUlidKey
{
    use HasUlids;

    public function getKey(): string
    {
        if ($this->getAttribute($this->getKeyName()) === null) {
            $this->setUniqueIds();
        }

        return strval($this->getAttribute($this->getKeyName()));
    }

    public function identityType(): string
    {
        return $this->getMorphClass();
    }

    public function identityId(): string
    {
        return $this->getKey();
    }
}
