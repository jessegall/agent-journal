<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\RemoveScriptEditorChat;

use App\Agents\Commands\RetireAgent\RetireAgentCommand;
use App\Agents\Models\Agent;
use App\Bus\Attributes\Atomic;
use App\Bus\Contracts\CommandHandler;
use App\Inboxes\Commands\RemoveInboxMembers\RemoveInboxMembersCommand;
use App\Resolvers\Agents\AgentResolver;
use App\Support\AssignmentResult;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;
use App\Support\Time\Contracts\ServerClock;
use Domain\Profiles\Exceptions\ProfileDraftRefused;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Resolvers\ProfileResolver;
use Domain\Scripts\Models\ScriptEditorBinding;
use Generator;
use PhpOption\Option;

// ----------[ Scopes ]----------

#[Scoped(Profile::class, new PredicateScope('withKey', new Bind('profile')))]

#[Scoped(Agent::class, new PredicateScope('editingScript', new Bind('profile.key'), new Bind('actor.id')))]

// ----------[ Attributes ]----------

#[Atomic]

final readonly class RemoveScriptEditorChatHandler implements CommandHandler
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
        $editor = $binding->owningActor();

        yield new RetireAgentCommand($editor->id);
        yield new RemoveInboxMembersCommand($binding->chat_id, [$owner, $editor]);

        $binding->remove($this->clock->now());
    }

    /**
     * The owner's current script editor binding of the profile, at the position the owner saw.
     *
     * @throws ProfileDraftRefused when the owner binds no editor there
     */
    private function boundEditorAt(RemoveScriptEditorChatCommand $command): ScriptEditorBinding
    {
        $agent = $this->agent->resolve()->getOrElse(null);
        $binding = $agent?->currentScriptEditorBinding;

        if ($this->hasUnrelatedEditor($binding, $command)) {
            throw ProfileDraftRefused::scriptEditorNotBound();
        }

        return $binding;
    }

    /** @phpstan-assert-if-false =\Domain\Scripts\Models\ScriptEditorBinding $binding */
    private function hasUnrelatedEditor(
        \App\Support\Eloquent\JournalModel|null $binding,
        \Domain\Profiles\Commands\RemoveScriptEditorChat\RemoveScriptEditorChatCommand $command,
    ): bool
    {
        return ! $binding instanceof ScriptEditorBinding || $binding->id !== $command->position;
    }
}
