<?php

declare(strict_types=1);

namespace App\Accounts\Data;

use App\Drivers\Contracts\AgentDriver;
use App\Drivers\DriverKey;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The sign-in methods one driver declares on this host, in the order the form lists them, OAuth first.
 *
 * @deprecated
 */
#[TypeScript]
final class DriverMethodsData extends Data
{
    /**
     * @param  list<SignInMethodData>  $methods
     */
    public function __construct(
        public readonly DriverKey $driver,
        #[DataCollectionOf(SignInMethodData::class)]
        public readonly array $methods,
    ) {}

    public static function fromAgentDriver(AgentDriver $driver): self
    {
        return self::from(['driver' => $driver->key(), 'methods' => $driver->signInProtocols()]);
    }
}
