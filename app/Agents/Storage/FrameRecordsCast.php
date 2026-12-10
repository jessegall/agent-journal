<?php

declare(strict_types=1);

namespace App\Agents\Storage;

use App\Agents\Storage\Data\StoredFrameList;
use App\Support\Storage\FrameRecordList;
use App\Support\Storage\StoredJson;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * Reads and writes the frames column as a versioned FrameRecordList value, and refuses a stored value it cannot read.
 *
 * @implements CastsAttributes<FrameRecordList, FrameRecordList>
 *
 * @deprecated
 */
final class FrameRecordsCast implements CastsAttributes
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function get(Model $model, string $key, mixed $value, array $attributes): FrameRecordList
    {
        return StoredJson::read($key, $value, fn (string $stored) => StoredFrameList::from($stored)->toRecords());
    }

    /**
     * @param  FrameRecordList  $value
     * @param  array<string, mixed>  $attributes
     */
    public function set(Model $model, string $key, mixed $value, array $attributes): string
    {
        return StoredFrameList::fromFrameRecords($value)->toJson();
    }
}
