<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\StartScriptEditorChat;

use App\Support\Resolver\Attributes\Load;
use App\Resolvers\Agents\AgentResolver;
use App\Agents\Models\Agent;
use App\Accounts\AccountList;
use App\Actors\ActorReference;
use App\Agents\Commands\StartAgent\StartAgentCommand;
use App\Agents\Dtos\AgentStart;
use App\Agents\Dtos\AgentStartConfiguration;
use App\Bus\Attributes\Atomic;
use App\Bus\Child;
use App\Bus\Results\AfterCommit;
use App\Drivers\DriverService;
use App\Profiles\Data\ProfileBase;
use App\Profiles\Exceptions\ProfileDraftRefused;
use App\Profiles\Jobs\StopIdleScriptEditor;
use App\Profiles\Models\Profile;
use App\Profiles\Models\ScriptEditorBinding;
use App\Profiles\ProfileKey;
use App\Resolvers\Profiles\ProfileResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;
use App\Support\Time\Contracts\ServerClock;
use Domain\Chat\Commands\StartChat\StartChatCommand;
use Domain\Chat\Commands\Support\ChatCommandHandler;
use Generator;
use PhpOption\Option;

// ----------[ Scopes ]----------

#[Scoped(Profile::class, new PredicateScope('withKey', new Bind('profile')))]

#[Scoped(Agent::class, new PredicateScope('editsScriptFor', new Bind('profile'), new Bind('actor.id')))]

// ----------[ Attributes ]----------

#[Atomic]

final readonly class StartScriptEditorChatHandler extends ChatCommandHandler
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
     * @return Generator<int, StartAgentCommand|StartChatCommand|AfterCommit, mixed, ScriptEditorBinding>
     */
    public function handle(StartScriptEditorChatCommand $command): Generator
    {
        $this->assertProfileActive();

        $owner = $command->actor();

        $found = $this->currentBinding();

        if ($found->isDefined()) {
            return $found->get();
        }

        $profile = $command->profile;

        $start = $this->startFor($profile);

        $agent = yield from Child::result(new StartAgentCommand($start));

        $editor = ActorReference::forAgent($agent->id);

        $inbox = yield from Child::result(new StartChatCommand([$owner, $editor]));

        $now = $this->clock->now();
        $binding = ScriptEditorBinding::create($profile, $owner, $editor->id, $inbox->id, $now);
        $stop = StopIdleScriptEditor::forBinding($binding);

        yield AfterCommit::job($stop);

        return $binding;
    }

    /** @return Option<ScriptEditorBinding> */
    private function currentBinding(): Option
    {
        $editors = $this->agent->resolve();

        return $editors->flatMap(static fn (Agent $editor) => Option::fromValue($editor->currentScriptEditorBinding));
    }

    private function startFor(ProfileKey $profile): AgentStart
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
