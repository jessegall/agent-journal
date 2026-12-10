<?php

declare(strict_types=1);

namespace App\Sessions\Data;

use App\Drivers\DriverKey;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * @deprecated
 */
#[TypeScript]
final class ProfileDriverDefaultSet extends Data
{
    /**
     * @param  list<ProfileDriverDefault>  $drivers
     */
    public function __construct(#[DataCollectionOf(ProfileDriverDefault::class)]
        public readonly array $drivers = []) {}

    public function of(DriverKey $key): ProfileDriverDefault
    {
        foreach ($this->drivers as $driver) {
            if ($driver->driver->equals($key)) {
                return $driver;
            }
        }

        return new ProfileDriverDefault($key);
    }
}
