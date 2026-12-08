<?php

declare(strict_types=1);

namespace App\Resolvers\Notifications;

use App\Actors\ActorReference;
use App\Notifications\Dtos\Support\RecipientScopeSelection;
use App\Notifications\Models\NotificationScope;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use PhpOption\Option;

/**
 * The recipient's notification scope, locked for a change, when it has ever received a notification.
 *
 * @extends AbstractResolver<Option<NotificationScope>>
 */
final class LockedRecipientScopeResolver extends AbstractResolver
{
    /**
     * @param  NotificationScopeResolver<Option<NotificationScope>>  $scope
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Lock, Scoped(NotificationScopeResolver::OF_RECIPIENT)]
        private readonly NotificationScopeResolver $scope,

    ) {}

    /**
     * The resolver of the recipient's scope.
     */
    public static function of(string $key, ActorReference $recipient): self
    {
        $selection = new RecipientScopeSelection($key, $recipient);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context);
    }

    /**
     * @return Option<NotificationScope>
     */
    protected function resolveValue(): Option
    {
        return $this->scope->resolve();
    }
}
