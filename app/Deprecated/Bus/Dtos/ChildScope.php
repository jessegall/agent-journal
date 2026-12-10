<?php

declare(strict_types=1);

namespace App\Deprecated\Bus\Dtos;

use App\Deprecated\Access\Contracts\AuthoritySource;
use App\Deprecated\Access\Dtos\FrameGrant;
use App\Deprecated\Actors\ActorReference;
use App\Agents\AgentContext;
use PhpOption\Option;
use Spatie\LaravelData\Dto;

/**
 * The scopes a child command was declared under: its actor and authority, the signed call context and the engine
 * frame grant. Project and request key are the request's own and stay as they are.
 *
 * @deprecated
 */
final class ChildScope extends Dto
{
    /**
     * @param  Option<AgentContext>  $session
     * @param  Option<FrameGrant>  $engineFrame
     */
    public function __construct(
        public readonly ActorReference $actor,
        public readonly AuthoritySource $authority,
        public readonly Option $session,
        public readonly Option $engineFrame,
    ) {}
}
