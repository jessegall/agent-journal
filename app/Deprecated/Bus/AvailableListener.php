<?php

declare(strict_types=1);

namespace App\Deprecated\Bus;

use App\Deprecated\Domains\Contracts\DomainAvailability;
use App\Deprecated\Domains\DependedDomainValidator;
use Illuminate\Container\Container;
use Illuminate\Contracts\Events\Dispatcher;

/**
 * A domain's listener as the dispatcher holds it: it runs the real listener only while the domain that owns the
 * listener is available, asked when the event is delivered; otherwise the event passes it by.
 *
 * @deprecated
 */
final readonly class AvailableListener
{
    /**
     * @param  string  $listener  the listener as the event map names it, Class or Class@method
     */
    public function __construct(public string $owner, public string $listener) {}

    public function __invoke(mixed ...$eventArguments): mixed
    {
        if (! $this->isAvailable()) {
            return null;
        }

        return Container::getInstance()->make(Dispatcher::class)->makeListener($this->listener)('', $eventArguments);
    }

    /**
     * Whether the domain that owns the listener is on, and every domain it is marked #[DependsOn] is installed and on,
     * asked at each delivery.
     */
    public function isAvailable(): bool
    {
        $container = Container::getInstance();
        $listenerClass = explode('@', $this->listener, 2)[0];

        return $container->make(DomainAvailability::class)->isEnabled($this->owner)
            && $container->make(DependedDomainValidator::class)->isRunnable($listenerClass);
    }
}
