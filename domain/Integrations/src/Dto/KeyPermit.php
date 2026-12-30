<?php

declare(strict_types=1);

namespace Domain\Integrations\Dto;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Domain\Integrations\Models\IntegrationAccount;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * Lets whoever holds it open the key of one account, and send it to the servers of that account's service alone.
 */
final class KeyPermit extends JournalData
{
    /**
     * @param  string  $accountId
     * @param  string  $provider  the short name of the service the key is of
     * @param  Option<string>  $username  who the account is signed in as
     * @param  Option<string>  $reference  where the key is sealed; none for a service that takes no key
     * @param  string  $owner  who the key was sealed for
     * @param  list<string>  $hosts  the servers the key may go to
     */
    private function __construct(
        #[Ulid]
        public readonly string $accountId,
        public readonly string $provider,
        public readonly Option $username,
        public readonly Option $reference,
        public readonly string $owner,
        public readonly array $hosts,
    ) {}

    /**
     * A permit for the key the account keeps.
     */
    public static function of(IntegrationAccount $account): self
    {
        return new self(
            $account->id,
            $account->provider,
            Option::fromOption($account->login),
            $account->keyReference(),
            $account->secretOwner(),
            $account->keyHosts(),
        );
    }

    /**
     * A permit for a key the account does not keep yet, to try it at its service.
     */
    public static function toTry(IntegrationAccount $account, string $reference): self
    {
        return new self(
            $account->id,
            $account->provider,
            Option::fromOption($account->login),
            new Some($reference),
            $account->secretOwner(),
            $account->keyHosts(),
        );
    }

    /**
     * The same permit for the key the account keeps by now; refused for another account.
     */
    public function renewedFor(IntegrationAccount $account): self
    {
        throw_if($account->id !== $this->accountId, IntegrationAccountRefused::unavailable());

        return clone ($this, ['reference' => $account->keyReference()]);
    }

    /**
     * The first server the key may go to, which for a Git server is the only one.
     */
    public function host(): string
    {
        return array_first($this->hosts) ?? throw IntegrationAccountRefused::unavailable();
    }

    /**
     * Where the key is sealed that goes to the server; refused for a server of another service, and without a key.
     */
    public function referenceFor(string $host): string
    {
        $refusal = IntegrationAccountRefused::unavailable();

        throw_unless(in_array($host, $this->hosts, true), $refusal);

        return $this->reference->getOrThrow($refusal);
    }
}
