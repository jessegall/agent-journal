<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use Spatie\LaravelData\Attributes\MapOutputName;
use Spatie\LaravelData\Data;

final class GithubDeviceRequest extends Data
{
    public function __construct(
        #[MapOutputName('client_id')]
        public readonly string $clientId,
        public readonly string $scope = 'repo',
    ) {}
}
