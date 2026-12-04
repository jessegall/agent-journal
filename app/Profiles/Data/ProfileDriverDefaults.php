<?php

declare(strict_types=1);

namespace App\Profiles\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class ProfileDriverDefaults extends Data
{
    /**
     * @param  list<ProfileDriverDefault>  $drivers
     */
    public function __construct(#[DataCollectionOf(ProfileDriverDefault::class)]
        public readonly array $drivers = []) {}

    public function of(string $key): ProfileDriverDefault
    {
        foreach ($this->drivers as $driver) {
            if ($driver->driver === $key) {
                return $driver;
            }
        }

        return new ProfileDriverDefault($key, null, null);
    }
}
