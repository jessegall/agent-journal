<?php

declare(strict_types=1);

namespace Domain\Secrets;

use App\Engine\Domains\Contracts\DomainApi;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Engine\Secrets\Contracts\SecretStorage;
use Domain\Secrets\Models\Secret;
use Domain\Secrets\Resources\SecretResource;
use Domain\Secrets\Support\SecretTokens;
use Override;

/**
 * The reads of the secrets for other domains.
 */
final readonly class SecretsApi implements Contracts\SecretsApi, DomainApi
{
    public function __construct(private SecretStorage $secrets, private SecretTokens $tokens) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function findOwned(string $token, string $ownerId): Option
    {
        return $this->ownedBy($ownerId, $token)->map(
            static fn (Secret $secret): SecretResource => $secret->asResource(),
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function valueOf(string $token, string $ownerId): Option
    {
        return $this->ownedBy($ownerId, $token)->map(fn (Secret $secret): string => $secret->openWith($this->secrets));
    }

    /**
     * The secret of the owner the token stands for.
     *
     * @param  string  $ownerId
     * @param  string  $token
     * @return Option<Secret>
     */
    private function ownedBy(string $ownerId, string $token): Option
    {
        return Option::fromArraysValue($this->tokens->tokensIn($token), $token)->flatMap(
            static fn (string $name): Option => Secret::query()
                ->forActorId($ownerId)
                ->whereKey(RecordReference::fromText($name)->id)
                ->option(),
        );
    }
}
