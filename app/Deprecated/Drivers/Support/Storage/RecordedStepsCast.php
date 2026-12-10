<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Support\Storage;

use App\Deprecated\Drivers\Support\Storage\Data\RecordedStepList;
use App\Deprecated\Support\Storage\StoredJson;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * Reads and writes the steps column as a versioned RecordedStepList value, and refuses a stored value it cannot read.
 *
 * @implements CastsAttributes<RecordedStepList, RecordedStepList>
 *
 * @deprecated
 */
final class RecordedStepsCast implements CastsAttributes
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function get(Model $model, string $key, mixed $value, array $attributes): RecordedStepList
    {
        return StoredJson::read(
            $key,
            $value,
            fn (string $stored) => RecordedStepList::from($stored)->assertCurrentVersion(),
        );
    }

    /**
     * @param  RecordedStepList  $value
     * @param  array<string, mixed>  $attributes
     */
    public function set(Model $model, string $key, mixed $value, array $attributes): string
    {
        return $value->toJson();
    }
}
