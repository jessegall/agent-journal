<?php

declare(strict_types=1);

namespace App\Bus\Data;

use App\Access\Contracts\AuthoritySource;
use App\Access\Data\FrameGrant;
use App\Bus\Enums\CommandEntry;
use App\Support\ActorReference;
use App\Support\AgentContext;
use PhpOption\Option;
use Spatie\LaravelData\Dto;

/**
 * The scopes a child command was declared under: its actor and authority, the signed call context, the engine frame
 * grant and the trusted entry open then. Project and request key are the request's own and stay as they are.
 */
final class ChildScope extends Dto
{
    /**
     * @param  Option<AgentContext>  $session
     * @param  Option<FrameGrant>  $engineFrame
     * @param  Option<CommandEntry>  $entry
     */
    public function __construct(
        public readonly ActorReference $actor,
        public readonly AuthoritySource $authority,
        public readonly Option $session,
        public readonly Option $engineFrame,
        public readonly Option $entry,
    ) {}
}
