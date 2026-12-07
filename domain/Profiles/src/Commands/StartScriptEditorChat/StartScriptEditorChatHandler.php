<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\StartScriptEditorChat;

use App\Accounts\AccountList;
use App\Actors\ActorReference;
use App\Agents\Commands\StartAgent\StartAgentCommand;
use App\Agents\Dtos\AgentStart;
use App\Agents\Dtos\AgentStartConfiguration;
use App\Agents\Models\Agent;
use App\Bus\Attributes\Atomic;
use App\Bus\Child;
use App\Bus\Contracts\CommandHandler;
use App\Bus\Results\AfterCommit;
use App\Drivers\DriverService;
use App\Inboxes\Commands\OpenInbox\OpenInboxCommand;
use App\Resolvers\Agents\AgentResolver;
use App\Sessions\Data\ProfileBase;
use App\Sessions\Support\StartProfileKey;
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
use Domain\Scripts\Jobs\StopIdleScriptEditor;
use Domain\Scripts\Models\ScriptEditorBinding;
use Generator;
use PhpOption\Option;

// ----------[ Scopes ]----------

#[Scoped(Profile::class, new PredicateScope('withKey', new Bind('profile')))]

#[Scoped(Agent::class, new PredicateScope('editingScript', new Bind('profile.key'), new Bind('actor.id')))]

// ----------[ Attributes ]----------

#[Atomic]

final readonly class StartScriptEditorChatHandler implements CommandHandler
{
    /**
     * @param  AgentResolver<Option<Agent>>  $agent
     * @param  ProfileResolver<Profile>  $profile
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Lock, Load('currentScriptEditorBinding')]
        private AgentResolver $agent,

        #[Lock]
        private ProfileResolver $profile,

        // ----------[ Dependencies ]----------

        private AccountList $accounts,
        private DriverService $drivers,
        private ServerClock $clock,

    ) {}

    /**
     * @return Generator<int, StartAgentCommand|OpenInboxCommand|AfterCommit, mixed, ScriptEditorBinding>
     */
    public function handle(StartScriptEditorChatCommand $command): Generator
    {
        $found = $this->currentBinding();

        if ($found->isDefined()) {
            return $found->get();
        }

        $agent = yield from Child::result(new StartAgentCommand($this->startFor($command->profile)));
        $inbox = yield from Child::result($this->openEditorInbox($command, $agent->id));

        $binding = $this->bindEditor($command, $agent->id, $inbox->id);

        yield $this->scheduleIdleStop($binding);

        return $binding;
    }

    /** @return Option<ScriptEditorBinding> */
    private function currentBinding(): Option
    {
        $this->assertProfileActive();

        $agent = $this->agent->resolve()->getOrElse(null);
        $binding = $agent?->currentScriptEditorBinding;

        return Option::fromValue($binding instanceof ScriptEditorBinding ? $binding : null);
    }

    private function openEditorInbox(StartScriptEditorChatCommand $command, string $agentId): OpenInboxCommand
    {
        $editor = ActorReference::forAgent($agentId);

        return new OpenInboxCommand([$command->actor(), $editor]);
    }

    private function bindEditor(StartScriptEditorChatCommand $command, string $agentId, string $inboxId): ScriptEditorBinding
    {
        $editor = AgentResolver::one($agentId)->locked()->resolve();
        $owner = $command->actor();
        $now = $this->clock->now();

        return ScriptEditorBinding::create($command->profile->key, $owner, $editor, $inboxId, $now);
    }

    private function scheduleIdleStop(ScriptEditorBinding $binding): AfterCommit
    {
        $stop = StopIdleScriptEditor::forBinding($binding)->delay($binding->due_at);

        return AfterCommit::job($stop);
    }

    private function startFor(StartProfileKey $profile): AgentStart
    {
        $base = ProfileBase::scriptEditor();

        foreach ($this->drivers->containerDrivers() as $driver) {
            $account = $this->accounts->startAccountOf($driver->key());

            if ($account === null) {
                continue;
            }

            $name = mb_substr("Script editor for {$profile}", 0, AgentStart::NAME_CHARACTER_LIMIT);

            return new AgentStart(
                name: $name,
                configuration: new AgentStartConfiguration(
                    driver: $driver->key(),
                    accountId: $account->id,
                    model: $account->start_model ?? $driver->models()[0],
                    effort: $account->start_effort ?? $driver->defaultEffort(),
                ),
                profileKey: $base->key,
            );
        }

        throw ProfileDraftRefused::noScriptEditorAccount();
    }

    private function assertProfileActive(): void
    {
        if ($this->profile->resolve()->isRetired()) {
            throw ProfileDraftRefused::scriptEditorNotBound();
        }
    }
}
