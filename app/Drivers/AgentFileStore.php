<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Accounts\Contracts\LoginFileWriter;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\CleanUp\Contracts;
use App\Engine\Drivers\Contracts\DriverLauncher;
use App\Engine\Presence\Contracts\PresenceReader;
use App\Engine\Sessions\Commands\ForgetAgentSessions\ForgetAgentSessionsCommand;
use App\Engine\Sessions\Models\AgentSession;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\TurnLock;
use Illuminate\Container\Attributes\Config;
use Illuminate\Filesystem\Filesystem;
use Override;

/**
 * Finds the files of agents by the folder each container shared with the journal, and removes that folder last, so what
 * failed half way is found again.
 */
final readonly class AgentFileStore implements Contracts\AgentFileStore
{
    public function __construct(
        private Filesystem $files,
        private LoginFileWriter $logins,
        private AccountProviderRegistry $providers,
        private DriverLauncher $launcher,
        private PresenceReader $presences,
        private TurnLock $lock,
        private CommandBus $commands,
        #[Config('journal.accounts.driver_stdio_root')]
        private string $sharedRoot,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function actorIds(): array
    {
        if (! $this->files->isDirectory($this->sharedRoot)) {
            return [];
        }

        return AgentContainer::actorIdsOf($this->files->directories($this->sharedRoot));
    }

    /**
     * {@inheritDoc}
     *
     * The lock of its turn is held meanwhile, so no new one can start in between.
     */
    #[Override]
    public function removeUnused(string $actorId): void
    {
        if (! $this->lock->hasTaken($actorId)) {
            return;
        }

        try {
            if (! $this->isWorking($actorId)) {
                $this->remove($actorId);
            }
        } finally {
            $this->lock->release($actorId);
        }
    }

    /**
     * Whether the agent is online or has a run open.
     */
    private function isWorking(string $actorId): bool
    {
        return $this->presences->isOnline($actorId) || DriverRun::query()->openOfActor($actorId)->exists();
    }

    /**
     * Removes the agent's container, its transcripts and its shared folder.
     */
    private function remove(string $actorId): void
    {
        $this->launcher->stopAgentContainer($actorId);

        foreach (AgentSession::query()->forActorId($actorId)->get() as $session) {
            $this->removeTranscriptsOf($session);
        }

        $this->commands->dispatch(new ForgetAgentSessionsCommand($actorId));

        $this->files->deleteDirectory(new AgentContainer($actorId)->sharedFolderIn($this->sharedRoot));
    }

    /**
     * Removes the transcripts of the session from the accounts of its provider.
     */
    private function removeTranscriptsOf(AgentSession $session): void
    {
        $provider = $this->providers->of($session->driver);
        $accountIds = Account::query()->heldFor($provider)->textsOf('id');

        $this->logins->removeSession($session->provider_session_id, $accountIds);
    }
}
