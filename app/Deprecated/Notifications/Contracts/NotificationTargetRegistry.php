<?php

declare(strict_types=1);

namespace App\Deprecated\Notifications\Contracts;

/**
 * Where a domain registers the resolver of its own notification target key, such as report, at boot.
 *
 * @deprecated
 */
interface NotificationTargetRegistry
{
    /**
     * @param  class-string<NotificationTargetQuery>  $resolverClass
     */
    public function register(string $key, string $resolverClass): void;
}
