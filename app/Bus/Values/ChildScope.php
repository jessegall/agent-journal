<?php

declare(strict_types=1);

namespace App\Bus\Values;

use App\Access\Contracts\AuthoritySource;
use App\Access\Values\FrameGrant;
use App\Accounts\Enums\CommandEntry;
use App\Support\ActorReference;
use App\Support\AgentContext;
use PhpOption\Option;

/**
 * The scopes a child command was declared under: its actor and authority, the signed call context, the engine frame
 * grant and the trusted entry open then. Project and request key are the request's own and stay as they are.
 */
final readonly class ChildScope
{
    /**
     * @param  Option<AgentContext>  $session
     * @param  Option<FrameGrant>  $engineFrame
     * @param  Option<CommandEntry>  $entry
     */
    public function __construct(
        public ActorReference $actor,
        public AuthoritySource $authority,
        public Option $session,
        public Option $engineFrame,
        public Option $entry,
    ) {}
}
