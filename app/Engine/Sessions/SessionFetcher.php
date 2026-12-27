<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Drivers\Accounts\Contracts\LoginFileWriter;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\LoseAgentSession\LoseAgentSessionCommand;
use App\Engine\Sessions\Commands\MoveAgentSession\MoveAgentSessionCommand;
use App\Engine\Sessions\Resources\AgentSessionResource;

/**
 * Brings the conversation of an agent to the account its next turn runs on, from the account that has the newest of it.
 */
final readonly class SessionFetcher
{
    public function __construct(private LoginFileWriter $logins, private CommandBus $commands) {}

    /**
     * Whether the account has the conversation of the session, which is brought there from another account when need be.
     *
     * @param  AgentSessionResource  $session
     * @param  string  $accountId
     * @return bool
     */
    public function bring(AgentSessionResource $session, string $accountId): bool
    {
        return $session->accountId->isSameAs(new Some($accountId)) || $this->fetch($session, $accountId);
    }

    /**
     * Looks for the conversation in every account, whichever it is known to be with, and brings it to this one. The
     * session is forgotten when it is nowhere any more.
     *
     * @param  AgentSessionResource  $session
     * @param  string  $accountId
     * @return bool whether it was found
     */
    public function fetch(AgentSessionResource $session, string $accountId): bool
    {
        $accountIds = [...Account::query()->held()->textsOf('id'), ...$session->accountId];

        if (! $this->logins->fetchSession($session->providerSessionId, $accountIds, $accountId)) {
            $this->commands->dispatch(new LoseAgentSessionCommand($session->id));

            return false;
        }

        $this->commands->dispatch(new MoveAgentSessionCommand($session->id, $accountId));

        return true;
    }
}
