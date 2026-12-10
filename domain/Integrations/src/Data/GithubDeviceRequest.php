<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Deprecated\Data\Attributes\Rules\ExternalId;
use Spatie\LaravelData\Attributes\MapOutputName;
use Spatie\LaravelData\Data;

/**
 * @deprecated
 */
final class GithubDeviceRequest extends Data
{
    public function __construct(
        #[ExternalId('GitHub')]
        #[MapOutputName('client_id')]
        public readonly string $clientId,
        public readonly string $scope = 'repo',
    ) {}
}
