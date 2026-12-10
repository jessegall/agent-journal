<?php

declare(strict_types=1);

namespace Domain\Rules\Policies;

use App\Access\Contracts\Policy;
use App\Actors\ActorReference;
use App\Actors\Contracts\Actor;
use App\Agents\Enums\AccessType;
use Domain\Rules\Models\Rule;
use Illuminate\Auth\Access\Response;

/**
 * Who may propose and review rules: the grants decide; that nobody approves their own proposal is the rule's own
 * invariant, for every actor.
 */
final readonly class RulePolicy implements Policy
{
    public static function model(): string
    {
        return Rule::class;
    }

    /**
     * A proposed rule is approved by anyone but the actor who proposed it.
     */
    public function edit(Actor $caller, Rule $rule): Response
    {
        if ($rule->isProposedBy(ActorReference::of($caller))) {
            return Response::deny('The actor who proposed a rule does not approve it.');
        }

        return Response::allow();
    }
}
