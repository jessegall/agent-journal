<?php

declare(strict_types=1);

namespace App\Deprecated\Resolvers\Notifications;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Notifications\Models\NotificationScope;
use App\Deprecated\Resolvers\Dtos\Support\RecipientScopeSelection;
use App\Deprecated\Support\Resolver\AbstractResolver;
use App\Deprecated\Support\Resolver\Attributes\Optional;
use App\Deprecated\Support\Resolver\ResolverContext;
use App\Deprecated\Support\Resolver\ResolverFactory;
use PhpOption\Option;
use App\Deprecated\Resolvers\Notifications\NotificationScopeResolver;

/**
 * The recipient's notification scope, when it has ever received a notification.
 *
 * @extends AbstractResolver<Option<NotificationScope>>
 *
 * @deprecated
 */
final class RecipientScopeResolver extends AbstractResolver
{
    /**
     * @param  NotificationScopeResolver<Option<NotificationScope>>  $scope
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional]
        private readonly NotificationScopeResolver $scope,

        // ----------[ Dependencies ]----------

        private readonly RecipientScopeSelection $page,

    ) {}

    /**
     * The resolver of the recipient's scope.
     */
    public static function of(string $key, ActorReference $recipient): self
    {
        $selection = new RecipientScopeSelection($key, $recipient);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context, ['page' => $selection]);
    }

    /**
     * @return Option<NotificationScope>
     */
    protected function resolveValue(): Option
    {
        return $this->scope->ofRecipient($this->page->key, $this->page->recipient)->resolve();
    }
}
