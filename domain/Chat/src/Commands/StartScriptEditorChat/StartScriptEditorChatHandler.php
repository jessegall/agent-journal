<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\StartScriptEditorChat;

use App\Accounts\AccountList;
use App\Actors\ActorReference;
use App\Agents\Commands\StartAgent\StartAgentCommand;
use App\Agents\Dtos\AgentStart;
use App\Agents\Dtos\AgentStartConfiguration;
use App\Bus\Attributes\AtomicChildren;
use App\Bus\Child;
use App\Drivers\DriverService;
use App\Profiles\Data\ProfileBase;
use App\Profiles\Exceptions\ProfileDraftRefused;
use App\Profiles\Jobs\StopIdleScriptEditor;
use App\Profiles\Models\Profile;
use App\Profiles\Models\ScriptEditorBinding;
use App\Profiles\ProfileKey;
use App\Resolvers\Profiles\ProfileResolver;
use App\Resolvers\Profiles\ScriptEditorBindingResolver;
use App\Support\Resolver\Attributes\Locked;
use App\Support\Time\Contracts\ServerClock;
use Domain\Chat\Commands\StartChat\StartChatCommand;
use Domain\Chat\Commands\Support\ChatCommandHandler;
use Generator;
use Illuminate\Contracts\Bus\Dispatcher;

#[AtomicChildren('An editor agent and its private chat are recorded together.')]
final readonly class StartScriptEditorChatHandler extends ChatCommandHandler
{
    /**
     * @param  ScriptEditorBindingResolver<ScriptEditorBinding>  $binding
     * @param  ProfileResolver<Profile>  $profile
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Locked]
        private ScriptEditorBindingResolver $binding,

        #[Locked]
        private ProfileResolver $profile,

        // ----------[ Dependencies ]----------

        private AccountList $accounts,
        private DriverService $drivers,
        private ServerClock $clock,
        private Dispatcher $jobs,

    ) {}

    /**
     * @return Generator<int, StartAgentCommand|StartChatCommand, string, string>
     */
    public function handle(StartScriptEditorChatCommand $command): Generator
    {
        $this->assertProfileActive($command->profile);

        $owner = $command->dispatchedBy();
        $found = $this->binding->currentFor($command->profile, $owner->id)->optional()->resolve();

        if ($found->isDefined()) {
            $current = $found->get();

            return $current->id;
        }

        $agent = (yield from Child::run(new StartAgentCommand($this->startFor($command->profile))))->get();
        $inbox = (yield from Child::run(new StartChatCommand([$owner, ActorReference::forAgent($agent)])))->get();

        return $this->bindEditor($command->profile, $owner, $agent, $inbox);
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

    private function assertProfileActive(ProfileKey $key): void
    {
        $profile = $this->profile->byKey($key)->one()->resolve();

        if ($profile->isRetired()) {
            throw ProfileDraftRefused::scriptEditorNotBound();
        }
    }

    private function bindEditor(ProfileKey $profile, ActorReference $owner, string $agent, string $inbox): string
    {
        $binding = ScriptEditorBinding::create($profile, $owner, $agent, $inbox, $this->clock->now());

        $this->jobs->dispatch(new StopIdleScriptEditor($binding->id, $binding->generation)->delay($binding->due_at));

        return $binding->id;
    }
}
