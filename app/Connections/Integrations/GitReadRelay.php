<?php

declare(strict_types=1);

namespace App\Connections\Integrations;

use App\Models\Connections\GitTransferLease;
use App\Models\Connections\IntegrationAccount;
use Carbon\CarbonImmutable;
use SensitiveParameter;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The journal's side of a private transfer: a bridge proves its lease, the lease is checked against the durable state,
 * and only then is the account's token borrowed for one bounded Git read whose answer goes back to the bridge. The
 * token never leaves the journal.
 */
final readonly class GitReadRelay
{
    /**
     * How much of the provider's answer is passed on at a time: a pack is never held whole.
     */
    private const int CHUNK_BYTES = 65536;

    public function __construct(
        private GitRepositoryAccess $access,
        private IntegrationTokens $tokens,
        private IntegrationRegistry $registry,
        private GitTransfer $transfer,
    ) {}

    public function read(string $leaseId, string $token, GitReadRequest $read, CarbonImmutable $now): StreamedResponse
    {
        $lease = GitTransferLease::findLive($leaseId, $token, $now);
        $address = $this->access->addressFor($lease, $read->operation);
        $account = IntegrationAccount::query()->findOrFail($lease->integration_account_id);
        $owner = $account->owner_reference;

        $relay = fn (#[SensitiveParameter] string $token, IntegrationPolicy $approved) => $this->relay(
            $approved,
            $address,
            $read,
            $token,
        );

        return $this->tokens->forUse($owner, $account->id, ImportAccounts::CAPABILITY, $relay, $now);
    }

    private function relay(
        IntegrationPolicy $policy,
        string $address,
        GitReadRequest $read,
        #[SensitiveParameter]
        string $token,
    ): StreamedResponse {
        $username = $this->registry->get($policy->module)->gitUsername();
        $body = $this->transfer->read($policy, $username, $address, $read, $token)->toPsrResponse()->getBody();

        $body->rewind();

        return new StreamedResponse(function () use ($body): void {
            while (! $body->eof()) {
                echo $body->read(self::CHUNK_BYTES);
                flush();
            }
        }, 200, [
            'Content-Type' => $read->operation->contentType(),
            'Cache-Control' => 'no-store',
        ]);
    }
}
