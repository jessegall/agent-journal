<?php

declare(strict_types=1);

namespace App\Agents\Concerns;

use App\Drivers\DriverKey;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Contracts\BaseData;

/** @phpstan-require-implements BaseData 
 * @deprecated
 */
trait IncludesAgentStartConfiguration
{
    #[Computed]
    public DriverKey $driver {
        get => $this->configuration->driver;
    }

    #[Ulid]
    #[Computed]
    public string $accountId {
        get => $this->configuration->accountId;
    }

    #[Computed]
    public string $model {
        get => $this->configuration->model;
    }

    #[Computed]
    public string $effort {
        get => $this->configuration->effort;
    }

    /**
     * @param  array<string, mixed>  $properties
     * @return array<string, mixed>
     */
    public static function prepareForPipeline(array $properties): array
    {
        $keys = array_flip(['driver', 'accountId', 'account_id', 'model', 'effort']);
        $fields = array_intersect_key($properties, $keys);

        if (self::hasFields($fields)) {
            $properties['configuration'] = [
                ...$fields,
                'accountId' => $fields['accountId'] ?? $fields['account_id'] ?? null,
            ];
        }

        return array_diff_key($properties, $fields);
    }

    /** @phpstan-assert-if-true !array{} $fields */
    private static function hasFields(mixed $fields): bool
    {
        return $fields !== [];
    }
}
