<?php

declare(strict_types=1);

namespace App\Deprecated\Notifications;

use App\Deprecated\Notifications\Contracts\NotificationTargetQuery;
use App\Deprecated\Notifications\Contracts\NotificationTargetRegistry as NotificationTargetRegistryContract;
use App\Deprecated\Notifications\Exceptions\NotificationTargetUnregistered;
use App\Deprecated\Support\Registry;
use Illuminate\Container\Container;

/**
 * The resolver class of each notification target key, such as core.questions.question, registered once at boot and made
 * for each read, so it answers for the actor of that request.
 *
 * @deprecated
 */
final class NotificationTargetRegistry implements NotificationTargetRegistryContract
{
    /**
     * @var Registry<class-string<NotificationTargetQuery>>
     */
    private readonly Registry $resolvers;

    public function __construct()
    {
        $this->resolvers = Registry::once(
            NotificationTargetUnregistered::forKey(...),
            NotificationTargetUnregistered::twice(...),
        );
    }

    /**
     * @param  class-string<NotificationTargetQuery>  $resolverClass
     */
    public function register(string $key, string $resolverClass): void
    {
        $this->resolvers->put($key, $resolverClass);
    }

    /**
     * @throws NotificationTargetUnregistered
     */
    public function resolverFor(string $key): NotificationTargetQuery
    {
        return Container::getInstance()->make($this->resolvers->get($key));
    }
}
