<?php

declare(strict_types=1);

namespace App\Resolvers\Notifications;

use App\Actors\ActorReference;
use App\Notifications\Models\NotificationScope;
use App\Resolvers\Dtos\Support\RecipientScopeSelection;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use PhpOption\Option;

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
