<?php

declare(strict_types=1);

namespace App\Agents\Concerns;

use App\Drivers\DriverKey;
use App\Profiles\ProfileKey;
use Spatie\LaravelData\Attributes\Computed;

trait IncludesAgentStartConfiguration
{
    #[Computed]
    public DriverKey $driver {
        get => $this->configuration->driver;
    }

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

    #[Computed]
    public ProfileKey $profileKey {
        get => $this->configuration->profileKey;
    }

    /**
     * @param  array<string, mixed>  $properties
     * @return array<string, mixed>
     */
    public static function prepareForPipeline(array $properties): array
    {
        $fields = array_intersect_key(
            $properties,
            array_flip(['driver', 'accountId', 'account_id', 'model', 'effort', 'profileKey', 'profile_key']),
        );

        if ($fields !== []) {
            $properties['configuration'] = [
                ...$fields,
                'accountId' => $fields['accountId'] ?? $fields['account_id'] ?? null,
                'profileKey' => $fields['profileKey'] ?? $fields['profile_key'] ?? null,
            ];
        }

        return array_diff_key($properties, $fields);
    }
}
