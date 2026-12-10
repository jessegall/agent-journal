<?php

declare(strict_types=1);

namespace App\Deprecated\Records;

use App\Deprecated\Records\Contracts\RecordSummaryRegistry as RecordSummaryRegistryContract;
use App\Deprecated\Records\Contracts\SummaryProvider;
use App\Deprecated\Records\Exceptions\RecordProviderInvalid;
use App\Engine\Reflection\Contracts\ReflectorFactory;
use App\Deprecated\Support\Registry;
use Illuminate\Container\Attributes\Singleton;
use Illuminate\Container\Container;

/**
 * The summary provider of every record type whose owner registered one, made from the container when asked.
 *
 * @deprecated
 */
#[Singleton]
final class RecordSummaryRegistry implements RecordSummaryRegistryContract
{
    /**
     * @var Registry<class-string<SummaryProvider>>
     */
    private readonly Registry $providerOfType;

    public function __construct(private readonly Container $container, private readonly ReflectorFactory $reflectors)
    {
        $this->providerOfType = Registry::once(
            RecordProviderInvalid::unknown(...),
            RecordProviderInvalid::repeated(...),
        );
    }

    public function register(string $type, string $provider): void
    {
        if (! $this->reflectors->isSubclassOf($provider, SummaryProvider::class)) {
            throw RecordProviderInvalid::notAProvider($type, $provider);
        }

        $this->providerOfType->put($type, $provider);
    }

    public function types(): array
    {
        return $this->providerOfType->keys();
    }

    public function covers(string $type): bool
    {
        return $this->providerOfType->has($type);
    }

    public function providerOf(string $type): SummaryProvider
    {
        return $this->container->make($this->providerOfType->get($type));
    }
}
