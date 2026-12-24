<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Option;
use App\Http\Data\PageComponentData;
use Domain\Integrations\Contracts\KeySource;
use Domain\Integrations\Data\KeyLinkData;
use Domain\Secrets\Contracts\SecretContract;
use Domain\Secrets\Contracts\SecretsApi;
use Domain\Secrets\SecretFilters;
use Domain\Secrets\SecretsDomain;
use Override;

/**
 * The saved secrets of a user as keys of an integration.
 */
#[RequiresOptionalDomain(SecretsDomain::class)]
final readonly class SecretKeySource implements KeySource
{
    public function __construct(private SecretsApi $secrets) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function picker(): PageComponentData
    {
        return PageComponentData::ofPage(SecretsApi::class, 'exports/SecretPicker');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function linkTo(string $token, string $ownerId): Option
    {
        $owned = SecretFilters::standingFor($token)->ownedBy($ownerId);

        return $this->secrets->findFirst($owned)->map(static fn (SecretContract $secret): KeyLinkData => (
            KeyLinkData::from([
                'name' => $secret->name,
                'href' => route('secrets.show', $secret->id),
            ])
        ));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function valueOf(string $token, string $ownerId): Option
    {
        return $this->secrets->valueOf($token, $ownerId);
    }
}
