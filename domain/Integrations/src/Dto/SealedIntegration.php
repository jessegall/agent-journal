<?php

declare(strict_types=1);

namespace Domain\Integrations\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Integrations\Data\DescribedServiceData;

/**
 * A reviewed service with the reference of its sealed sign-in.
 */
final class SealedIntegration extends JournalDto
{
    /**
     * @param  DescribedServiceData  $service
     * @param  Option<string>  $signInReference  none for a public service, and for one that keeps the sign-in it has
     * @param  Option<string>  $keyToken  the saved key the sign-in points at
     */
    public function __construct(
        public readonly DescribedServiceData $service,
        public readonly Option $signInReference = new None(),
        public readonly Option $keyToken = new None(),
    ) {}

    /**
     * Whether the service signs in with what its account has already.
     */
    public function keepsSignIn(): bool
    {
        return $this->signInReference->isEmpty() && $this->service->signsIn();
    }
}
