<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\AllowAddressRequest;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Profiles\Commands\AddressRequestCommand;
use Domain\Profiles\Models\AddressRequest;
use Domain\Profiles\Resources\AddressRequestResource;

/**
 * Allows the addresses agents requested, which their profile may then reach.
 *
 * @extends AddressRequestCommand<AddressRequestResource>
 */
final readonly class AllowAddressRequestCommand extends AddressRequestCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(AddressRequest::class)]
        public string $requestId,
    ) {}
}
