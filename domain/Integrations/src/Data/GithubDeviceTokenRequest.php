<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Deprecated\Data\Attributes\Rules\ExternalId;
use SensitiveParameter;
use Spatie\LaravelData\Attributes\MapOutputName;
use Spatie\LaravelData\Data;

/**
 * @deprecated
 */
final class GithubDeviceTokenRequest extends Data
{
    public function __construct(
        #[ExternalId('GitHub')]
        #[MapOutputName('client_id')]
        public readonly string $clientId,
        #[MapOutputName('device_code'), SensitiveParameter]
        public readonly string $deviceCode,
        #[MapOutputName('grant_type')]
        public readonly string $grant = 'urn:ietf:params:oauth:grant-type:device_code',
    ) {}
}
