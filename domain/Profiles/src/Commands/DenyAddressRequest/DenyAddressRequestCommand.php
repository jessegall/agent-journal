<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\DenyAddressRequest;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Profiles\Commands\AddressRequestCommand;
use Domain\Profiles\Models\AddressRequest;
use Domain\Profiles\Resources\AddressRequestResource;

/**
 * Denies the addresses agents requested.
 *
 * @extends AddressRequestCommand<AddressRequestResource>
 */
final readonly class DenyAddressRequestCommand extends AddressRequestCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(AddressRequest::class)]
        public string $requestId,
    ) {}
}
