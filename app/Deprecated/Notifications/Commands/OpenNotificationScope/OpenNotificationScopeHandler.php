<?php

declare(strict_types=1);

namespace App\Deprecated\Notifications\Commands\OpenNotificationScope;

use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Notifications\Models\NotificationScope;
use App\Deprecated\Resolvers\Notifications\NotificationScopeResolver;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use App\Deprecated\Support\Resolver\Attributes\Optional;
use PhpOption\Option;
use App\Deprecated\Notifications\Commands\OpenNotificationScope\OpenNotificationScopeCommand;

/**
 * Answers the recipient's scope of the key, made when the recipient has none yet.
 *
 * @deprecated
 */
final readonly class OpenNotificationScopeHandler implements CommandHandler
{
    /**
     * @param  NotificationScopeResolver<Option<NotificationScope>>  $scope
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Lock]
        private NotificationScopeResolver $scope,

    ) {}

    public function handle(OpenNotificationScopeCommand $command): NotificationScope
    {
        $existing = $this->scope->ofRecipient($command->key, $command->recipient)->resolve();

        if ($existing->isDefined()) {
            return $existing->get();
        }

        return NotificationScope::create($command->key, $command->recipient);
    }
}
