<?php

declare(strict_types=1);

namespace App\Resolvers\Inboxes;

use App\Inboxes\Dtos\Support\InboxNameSelection;
use App\Inboxes\Models\Inbox;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use PhpOption\Option;

/**
 * The inbox bound to this name; none before one is bound to it.
 *
 * @extends AbstractResolver<Option<Inbox>>
 */
final class NamedInboxResolver extends AbstractResolver
{
    /**
     * @param  InboxResolver<Option<Inbox>>  $inbox
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Scoped(InboxResolver::WITH_NAME, 'name')]
        private readonly InboxResolver $inbox,

    ) {}

    /**
     * The resolver of the inbox bound to this name.
     */
    public static function withName(string $name): self
    {
        $selection = new InboxNameSelection($name);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context);
    }

    /**
     * @return Option<Inbox>
     */
    protected function resolveValue(): Option
    {
        return $this->inbox->resolve();
    }
}
