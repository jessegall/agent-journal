<?php

declare(strict_types=1);

namespace Domain\Secrets;

use App\Engine\Domains\Concerns\AccessesResources;
use App\Engine\Domains\Contracts\DomainApi;
use App\Engine\Domains\ModelQuery;
use App\Engine\Options\Option;
use App\Engine\Secrets\Contracts\SecretStorage;
use Domain\Secrets\Models\Secret;
use Domain\Secrets\Resources\SecretResource;
use Override;

/**
 * The reads of the secrets for other domains.
 */
final readonly class SecretsApi implements Contracts\SecretsApi, DomainApi
{
    /**
     * @use AccessesResources<Secret, SecretResource, SecretFilters>
     */
    use AccessesResources;

    public function __construct(private SecretStorage $secrets) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function valueOf(string $token, string $ownerId): Option
    {
        $owned = SecretFilters::standingFor($token)->ownedBy($ownerId);

        return Option::fromValue($owned->recordsOf($this->records())->first())
            ->map(fn (Secret $secret): string => $secret->openWith($this->secrets));
    }

    /**
     * Every secret.
     *
     * @return ModelQuery<Secret>
     */
    private function records(): ModelQuery
    {
        return Secret::query();
    }

    /**
     * {@inheritDoc}
     */
    private function unfiltered(): SecretFilters
    {
        return SecretFilters::all();
    }
}
