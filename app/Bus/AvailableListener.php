<?php

declare(strict_types=1);

namespace App\Bus;

use App\Support\Bootstrap\Contracts\Domains\DomainAvailability;
use Illuminate\Container\Container;
use Illuminate\Contracts\Events\Dispatcher;

/**
 * A domain's listener as the dispatcher holds it: it runs the real listener only while the domain that owns the
 * listener is available, asked when the event is delivered; otherwise the event passes it by.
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
     * Whether the domain that owns the listener is on, asked at each delivery.
     */
    public function isAvailable(): bool
    {
        return Container::getInstance()->make(DomainAvailability::class)->isEnabled($this->owner);
    }
}
