<?php

declare(strict_types=1);

namespace App\Resolvers\Inboxes;

use App\Assignments\Dtos\Support\AssigneeSelection;
use App\Inboxes\Models\Inbox;
use App\Resolvers\Inboxes\Scopes\AssigneeInboxScope;
use App\Support\Assign\AssigneeIdentity;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;

/**
 * The named inbox an assignment goes to, locked until the transaction ends; one that is gone refuses the assignee.
 *
 * @extends AbstractResolver<Inbox>
 */
final class AssigneeInboxResolver extends AbstractResolver
{
    /**
     * @param  InboxResolver<Inbox>  $inbox
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock, Scoped(new AssigneeInboxScope())]
        private readonly InboxResolver $inbox,

    ) {}

    /**
     * The resolver of the inbox an assignment to this assignee goes to.
     */
    public static function of(AssigneeIdentity $assignee): self
    {
        $selection = new AssigneeSelection($assignee);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context);
    }

    protected function resolveValue(): Inbox
    {
        return $this->inbox->resolve();
    }
}
