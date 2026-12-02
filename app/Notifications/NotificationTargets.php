<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Notifications\Contracts\NotificationTargetLookup;
use App\Notifications\Contracts\NotificationTargets as NotificationTargetsContract;
use App\Notifications\Exceptions\NotificationTargetUnregistered;
use App\Support\Registry;
use Illuminate\Container\Container;

/**
 * The resolver class of each notification target key, such as core.questions.question, registered once at boot and made
 * for each read, so it answers for the actor of that request.
 */
final class NotificationTargets implements NotificationTargetsContract
{
    /**
     * @var Registry<class-string<NotificationTargetLookup>>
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
     * @param  class-string<NotificationTargetLookup>  $resolverClass
     */
    public function register(string $key, string $resolverClass): void
    {
        $this->resolvers->put($key, $resolverClass);
    }

    /**
     * @throws NotificationTargetUnregistered
     */
    public function resolverFor(string $key): NotificationTargetLookup
    {
        return Container::getInstance()->make($this->resolvers->get($key));
    }
}
