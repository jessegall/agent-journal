<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\RemoveScriptEditorChat;

use App\Actors\ActorReference;
use App\Agents\Commands\RetireAgent\RetireAgentCommand;
use App\Bus\Attributes\AtomicChildren;
use App\Inboxes\Commands\LeaveInbox\LeaveInboxCommand;
use App\Profiles\Exceptions\ProfileDraftRefused;
use App\Resolvers\Profiles\ProfileResolver;
use App\Resolvers\Profiles\ScriptEditorBindingResolver;
use App\Support\AssignmentResult;
use App\Support\Resolver\Attributes\Resolver;
use App\Support\Time\Contracts\ServerClock;
use Domain\Chat\Commands\Support\ChatCommandHandler;
use Generator;

#[AtomicChildren('The old editor stops and closes as one action.')]
final readonly class RemoveScriptEditorChatHandler extends ChatCommandHandler
{
    public function __construct(
        private ServerClock $clock,
        #[Resolver(lock: true)]
        private ProfileResolver $profileResolver,
        #[Resolver(lock: true)]
        private ScriptEditorBindingResolver $scriptEditorBindingResolver,
    ) {}

    /**
     * @return Generator<int, RetireAgentCommand|LeaveInboxCommand, AssignmentResult|null, null>
     */
    public function handle(RemoveScriptEditorChatCommand $command): Generator
    {
        $this->profileResolver->byKey($command->profile)->one()->resolve();
        $owner = $command->dispatchedBy();
        $found = $this->scriptEditorBindingResolver->currentFor($command->profile, $owner->id)->optional()->resolve();

        if ($found->isEmpty()) {
            throw ProfileDraftRefused::scriptEditorNotBound();
        }

        $binding = $found->get();

        if ($binding->id !== $command->position) {
            throw ProfileDraftRefused::scriptEditorNotBound();
        }

        yield new RetireAgentCommand($binding->agent_id);

        yield new LeaveInboxCommand($binding->inbox_id, [$owner, ActorReference::forAgent($binding->agent_id)]);
        $binding->remove($this->clock->now());

        return null;
    }
}
