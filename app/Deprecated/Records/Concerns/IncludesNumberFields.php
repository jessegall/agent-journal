<?php

declare(strict_types=1);

namespace App\Deprecated\Records\Concerns;

use App\Deprecated\Records\RecordNumber;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Contracts\BaseData;

/** @phpstan-require-implements BaseData 
 * @deprecated
 */
trait IncludesNumberFields
{
    #[Ulid]
    #[Computed]
    public string $numberGroupId {
        get => $this->recordNumber->groupId;
    }

    #[Computed]
    public int $number {
        get => $this->recordNumber->number;
    }

    /**
     * @param  array<string, mixed>  $properties
     * @return array<string, mixed>
     */
    public static function prepareForPipeline(array $properties): array
    {
        $groupId = $properties['numberGroupId'] ?? null;
        $number = $properties['number'] ?? null;

        if (self::hasAssignedNumber($groupId, $number)) {
            $properties['recordNumber'] = new RecordNumber($groupId, $number);
        }

        unset($properties['numberGroupId'], $properties['number']);

        return $properties;
    }

    /**
     * @phpstan-assert-if-true =string $groupId
     * @phpstan-assert-if-true =int $number
     */
    private static function hasAssignedNumber(mixed $groupId, mixed $number): bool
    {
        return is_string($groupId) && is_int($number);
    }
}
