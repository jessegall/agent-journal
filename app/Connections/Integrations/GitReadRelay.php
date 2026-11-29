<?php

declare(strict_types=1);

namespace App\Connections\Integrations;

use App\Models\Connections\GitTransferLease;
use App\Models\Connections\IntegrationAccount;
use Carbon\CarbonImmutable;
use Illuminate\Http\Response;

/**
 * The journal's side of a private transfer: a bridge proves its lease, the lease is checked against the durable state,
 * and only then is the account's token borrowed for one bounded Git read whose answer goes back to the bridge. The
 * token never leaves the journal.
 */
final readonly class GitReadRelay
{
    public function __construct(
        private GitRepositoryAccess $access,
        private IntegrationTokens $tokens,
        private IntegrationRegistry $registry,
        private GitTransfer $transfer,
    ) {}

    public function read(string $leaseId, string $token, GitReadRequest $read, CarbonImmutable $now): Response
    {
        $lease = GitTransferLease::findLive($leaseId, $token, $now);
        $address = $this->access->addressFor($lease, $read->operation);
        $account = IntegrationAccount::query()->findOrFail($lease->integration_account_id);
        $owner = $account->ownerReference();

        $relay = fn (string $token, IntegrationPolicy $approved) => $this->relay($approved, $address, $read, $token);

        return $this->tokens->forUse($owner, $account->id, ImportAccounts::CAPABILITY, $relay, $now);
    }

    private function relay(IntegrationPolicy $policy, string $address, GitReadRequest $read, string $token): Response
    {
        $username = $this->registry->get($policy->module)->gitUsername();
        $answer = $this->transfer->read($policy, $username, $address, $read, $token);

        return new Response($answer->body(), 200, [
            'Content-Type' => $read->operation->contentType(),
            'Cache-Control' => 'no-store',
        ]);
    }
}
