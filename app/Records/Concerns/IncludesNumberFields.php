<?php

declare(strict_types=1);

namespace App\Records\Concerns;

use App\Records\RecordNumber;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Contracts\BaseData;

/** @phpstan-require-implements BaseData */
trait IncludesNumberFields
{
    #[Computed]
    #[Ulid]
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

        if (is_string($groupId) && is_int($number)) {
            $properties['recordNumber'] = new RecordNumber($groupId, $number);
        }

        unset($properties['numberGroupId'], $properties['number']);

        return $properties;
    }
}
