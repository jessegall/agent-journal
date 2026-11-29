<?php

declare(strict_types=1);

namespace App\Resolvers;

use App\Access\Contracts\CurrentAuthorizer;
use App\Accounts\AccountStartCounts;
use App\Accounts\AccountStartHistories;
use App\Accounts\Contracts\AccountStarts as AccountUsesContract;
use App\Accounts\Exceptions\AccountStartMissing;
use App\Actors\Contracts\IdentityLinks;
use App\Agents\Enums\AccessType;
use App\Models\Agents\Agent;
use App\Models\Agents\AgentSession;
use App\Models\Sessions\SessionProcess;
use App\Policies\AgentCleanupPolicy;
use App\Support\RecordIdentity;

/**
 * Reads the uses of accounts: how many process starts on each may still have or make a process, and the history of
 * the sessions linked to an account.
 */
final readonly class AccountUses implements AccountUsesContract
{
    public function __construct(
        private IdentityLinks $links,
        private CurrentAuthorizer $authorizer,
    ) {}

    public function counts(array $accounts): AccountStartCounts
    {
        $this->authorizeRead();

        return new AccountStartCounts(SessionProcess::resolveUnresolvedCountsByAccount($accounts));
    }

    public function histories(array $accounts, int $limit): AccountStartHistories
    {
        $this->authorizeRead();

        return new AccountStartHistories(AgentSession::resolveRecentUsesOf($accounts, $limit));
    }

    public function history(RecordIdentity $account, int $limit): array
    {
        $this->authorizeRead();

        $sessions = $this->links->among(AgentSession::query(), $account)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();

        return array_values($sessions->map(fn (AgentSession $session) => $session->useOf($account))->all());
    }

    public function accountOf(string $sessionId, string $accountType): RecordIdentity
    {
        $this->authorizeRead();
        $accounts = $this->links->linkedOfType(AgentSession::findById($sessionId), $accountType);

        if (count($accounts) !== 1) {
            throw AccountStartMissing::forSession($sessionId, $accountType, count($accounts));
        }

        return $accounts[0];
    }

    private function authorizeRead(): void
    {
        $this->authorizer->authorize(AgentCleanupPolicy::class, Agent::class, AccessType::Read);
    }
}
