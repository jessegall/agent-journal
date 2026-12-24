<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Support;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Option;
use App\Http\Data\PageComponentData;
use Domain\JournalLinks\Contracts\TunnelKeySource;
use Domain\Secrets\Contracts\SecretsApi;
use Domain\Secrets\SecretsDomain;
use Override;

/**
 * The saved secrets of a user as keys of a tunnel.
 */
#[RequiresOptionalDomain(SecretsDomain::class)]
final readonly class SecretTunnelKeySource implements TunnelKeySource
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
    public function valueOf(string $token, string $ownerId): Option
    {
        return $this->secrets->valueOf($token, $ownerId);
    }
}
