<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\RemoveScriptEditorChat;

use App\Actors\ActorReference;
use App\Agents\Commands\RetireAgent\RetireAgentCommand;
use App\Agents\Models\Agent;
use App\Bus\Attributes\Atomic;
use App\Inboxes\Commands\RemoveInboxMembers\RemoveInboxMembersCommand;
use App\Profiles\Exceptions\ProfileDraftRefused;
use App\Profiles\Models\Profile;
use App\Profiles\Models\ScriptEditorBinding;
use App\Resolvers\Agents\AgentResolver;
use App\Resolvers\Profiles\ProfileResolver;
use App\Support\AssignmentResult;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;
use App\Support\Time\Contracts\ServerClock;
use Domain\Chat\Commands\Support\ChatCommandHandler;
use Generator;
use PhpOption\Option;

// ----------[ Scopes ]----------

#[Scoped(Profile::class, new PredicateScope('withKey', new Bind('profile')))]

#[Scoped(Agent::class, new PredicateScope('editsScriptFor', new Bind('profile'), new Bind('actor.id')))]

// ----------[ Attributes ]----------

#[Atomic]

final readonly class RemoveScriptEditorChatHandler extends ChatCommandHandler
{
    /**
     * @param  ProfileResolver<Profile>  $profile
     * @param  AgentResolver<Option<Agent>>  $agent
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private ProfileResolver $profile,

        #[Optional, Lock, Load('currentScriptEditorBinding')]
        private AgentResolver $agent,

        // ----------[ Dependencies ]----------

        private ServerClock $clock,

    ) {}

    /**
     * @return Generator<int, RetireAgentCommand|RemoveInboxMembersCommand, AssignmentResult|null, void>
     */
    public function handle(RemoveScriptEditorChatCommand $command): Generator
    {
        $this->profile->resolve();

        $owner = $command->actor();

        $binding = $this->boundEditorAt($command);

        yield new RetireAgentCommand($binding->agent_id);
        yield new RemoveInboxMembersCommand($binding->chat_id, [$owner, ActorReference::forAgent($binding->agent_id)]);

        $binding->remove($this->clock->now());
    }

    /**
     * The owner's current script editor binding of the profile, at the position the owner saw.
     *
     * @throws ProfileDraftRefused when the owner binds no editor there
     */
    private function boundEditorAt(RemoveScriptEditorChatCommand $command): ScriptEditorBinding
    {
        $editors = $this->agent->resolve();
        $found = $editors->flatMap(static fn (Agent $editor) => Option::fromValue($editor->currentScriptEditorBinding));
        $atPosition = $found->filter(fn (ScriptEditorBinding $binding) => $binding->id === $command->position);

        return $atPosition->getOrThrow(ProfileDraftRefused::scriptEditorNotBound());
    }
}
