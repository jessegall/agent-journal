<?php

declare(strict_types=1);

namespace App\Deprecated\Bus;

use App\Deprecated\Bus\Contracts\Events\FactStaging;
use App\Deprecated\States\Contracts\Events\Event;
use Illuminate\Contracts\Container\Container;
use Illuminate\Contracts\Events\Dispatcher;

/**
 * Stages nothing and delivers a committed fact through the dispatcher bound at delivery, so a dispatcher swapped in
 * later, such as a test's fake, receives it: Core's staging while no area binds one that keeps more.
 *
 * @deprecated
 */
final readonly class DispatcherFactStaging implements FactStaging
{
    public function __construct(private Container $container) {}

    public function stage(Event $event): object|null
    {
        return null;
    }

    public function deliver(Event $event, object|null $staged = null): void
    {
        $this->container->make(Dispatcher::class)->dispatch($event);
    }
}
