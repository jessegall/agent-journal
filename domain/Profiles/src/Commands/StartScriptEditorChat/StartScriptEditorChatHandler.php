<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\StartScriptEditorChat;

use App\Accounts\AccountList;
use App\Accounts\Models\Account;
use App\Actors\ActorReference;
use App\Agents\Commands\StartAgent\StartAgentCommand;
use App\Agents\Dtos\AgentStart;
use App\Agents\Dtos\AgentStartConfiguration;
use App\Bus\Attributes\Atomic;
use App\Bus\Concerns\InteractsWithBus;
use App\Bus\Results\AfterCommit;
use App\Drivers\DriverService;
use App\Inboxes\Commands\OpenInbox\OpenInboxCommand;
use App\Resolvers\Accounts\AccountResolver;
use App\Sessions\Data\ProfileBase;
use App\Sessions\Support\StartProfileKey;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Time\Contracts\ServerClock;
use Domain\Profiles\Commands\Support\ProfileCommandHandler;
use Domain\Profiles\Exceptions\ProfileDraftRefused;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Resolvers\ProfileResolver;
use Domain\Scripts\Jobs\StopIdleScriptEditor;
use Domain\Scripts\Models\ScriptEditor;
use Domain\Scripts\Models\ScriptEditorBinding;
use Domain\Scripts\Resolvers\ScriptEditorResolver;
use Generator;
use Illuminate\Support\Collection;
use PhpOption\Option;

#[Atomic]

final readonly class StartScriptEditorChatHandler extends ProfileCommandHandler
{
    use InteractsWithBus;

    /**
     * @param  ScriptEditorResolver<Option<ScriptEditor>>  $editor
     * @param  ProfileResolver<Profile>  $profile
     * @param  AccountResolver<Collection<int, Account>>  $accounts
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Lock, Load('currentScriptEditorBinding')]
        #[Scoped(ScriptEditorResolver::EDITING_SCRIPT, 'profile.key', 'actor.id')]
        private ScriptEditorResolver $editor,

        #[Lock, Scoped(ProfileResolver::WITH_KEY, 'profile')]
        private ProfileResolver $profile,

        #[Many, Scoped(AccountResolver::BY_LABEL)]
        private AccountResolver $accounts,

        // ----------[ Dependencies ]----------

        private AccountList $accountList,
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

        $agent = yield from $this->childResult(new StartAgentCommand($this->startFor($command->profile)));
        $inbox = yield from $this->childResult($this->openEditorInbox($command, $agent->id));

        $binding = $this->bindEditor($command, $agent->id, $inbox->id);

        yield $this->scheduleIdleStop($binding);

        return $binding;
    }

    /** @return Option<ScriptEditorBinding> */
    private function currentBinding(): Option
    {
        $this->assertProfileActive();

        $agent = $this->editor->resolve()->getOrElse(null);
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
        $editor = ScriptEditorResolver::one($agentId)->locked()->resolve();
        $owner = $command->actor();
        $now = $this->clock->now();

        return $editor->createScriptEditorBinding($command->profile->key, $owner, $inboxId, $now);
    }

    private function scheduleIdleStop(ScriptEditorBinding $binding): AfterCommit
    {
        $resource = $binding->asResource();
        $stop = StopIdleScriptEditor::forBinding($resource)->delay($resource->dueAt);

        return $this->afterCommit($stop);
    }

    private function startFor(StartProfileKey $profile): AgentStart
    {
        $base = ProfileBase::scriptEditor();

        $accounts = $this->accounts->resolve()->map(static fn (Account $account) => $account->asResource());

        foreach ($this->drivers->containerDrivers() as $driver) {
            $found = $this->accountList->startAccountAmong($accounts, $driver->key());

            if ($found->isEmpty()) {
                continue;
            }

            $account = $found->get();

            $name = mb_substr("Script editor for {$profile}", 0, AgentStart::NAME_CHARACTER_LIMIT);

            return new AgentStart(
                name: $name,
                configuration: new AgentStartConfiguration(
                    driver: $driver->key(),
                    accountId: $account->id,
                    model: $account->startModel ?? $driver->models()[0],
                    effort: $account->startEffort ?? $driver->defaultEffort(),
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
