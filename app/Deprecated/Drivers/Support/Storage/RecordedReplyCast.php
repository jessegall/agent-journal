<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Support\Storage;

use App\Deprecated\Drivers\Support\Storage\Data\RecordedReply;
use App\Deprecated\Support\Storage\StoredJson;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * Reads and writes the answer column as a versioned RecordedReply value, and refuses a stored value it cannot read.
 *
 * @implements CastsAttributes<RecordedReply, RecordedReply>
 *
 * @deprecated
 */
final class RecordedReplyCast implements CastsAttributes
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function get(Model $model, string $key, mixed $value, array $attributes): RecordedReply
    {
        return StoredJson::read(
            $key,
            $value,
            fn (string $stored) => RecordedReply::from($stored)->assertCurrentVersion(),
        );
    }

    /**
     * @param  RecordedReply  $value
     * @param  array<string, mixed>  $attributes
     */
    public function set(Model $model, string $key, mixed $value, array $attributes): string
    {
        return $value->toJson();
    }
}
