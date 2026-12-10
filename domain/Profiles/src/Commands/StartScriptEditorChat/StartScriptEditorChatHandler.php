<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\StartScriptEditorChat;

use App\Deprecated\Accounts\AccountList;
use App\Deprecated\Accounts\Models\Account;
use App\Deprecated\Actors\ActorReference;
use App\Agents\Commands\StartAgent\StartAgentCommand;
use App\Agents\Dtos\AgentStart;
use App\Agents\Dtos\AgentStartConfiguration;
use App\Deprecated\Bus\Attributes\Atomic;
use App\Deprecated\Bus\Concerns\InteractsWithBus;
use App\Deprecated\Bus\Results\AfterCommit;
use App\Deprecated\Drivers\DriverService;
use App\Inboxes\Commands\OpenInbox\OpenInboxCommand;
use App\Deprecated\Resolvers\Accounts\AccountResolver;
use App\Deprecated\Sessions\Support\StartProfileKey;
use App\Deprecated\Support\Resolver\Attributes\Load;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use App\Deprecated\Support\Resolver\Attributes\Many;
use App\Deprecated\Support\Resolver\Attributes\Optional;
use App\Deprecated\Support\Time\Contracts\ServerClock;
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

/**
 * @deprecated
 */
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
        private ScriptEditorResolver $editor,

        #[Lock]
        private ProfileResolver $profile,

        #[Many]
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
        $found = $this->currentBinding($command);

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
    private function currentBinding(StartScriptEditorChatCommand $command): Option
    {
        $this->assertProfileActive($command);

        $agent = $this->editor->editingScript($command->profile->key, $command->actor()->id)->resolve()->getOrElse(null);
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
        $accounts = $this->accounts->byLabel()->resolve()->map(static fn (Account $account) => $account->asResource());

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
            );
        }

        throw ProfileDraftRefused::noScriptEditorAccount();
    }

    private function assertProfileActive(StartScriptEditorChatCommand $command): void
    {
        if ($this->profile->withKey($command->profile)->resolve()->isRetired()) {
            throw ProfileDraftRefused::scriptEditorNotBound();
        }
    }
}
