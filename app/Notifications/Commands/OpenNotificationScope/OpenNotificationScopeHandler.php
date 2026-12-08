<?php

declare(strict_types=1);

namespace App\Notifications\Commands\OpenNotificationScope;

use App\Bus\Contracts\CommandHandler;
use App\Notifications\Models\NotificationScope;
use App\Resolvers\Notifications\NotificationScopeResolver;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use PhpOption\Option;

/**
 * Answers the recipient's scope of the key, made when the recipient has none yet.
 */
final readonly class OpenNotificationScopeHandler implements CommandHandler
{
    /**
     * @param  NotificationScopeResolver<Option<NotificationScope>>  $scope
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Lock, Scoped(NotificationScopeResolver::OF_RECIPIENT)]
        private NotificationScopeResolver $scope,

    ) {}

    public function handle(OpenNotificationScopeCommand $command): NotificationScope
    {
        $existing = $this->scope->resolve();

        if ($existing->isDefined()) {
            return $existing->get();
        }

        return NotificationScope::create($command->key, $command->recipient);
    }
}
