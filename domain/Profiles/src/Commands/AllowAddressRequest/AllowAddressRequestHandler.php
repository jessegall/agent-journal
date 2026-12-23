<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\AllowAddressRequest;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Profiles\Models\AddressRequest;

#[Handles(AllowAddressRequestCommand::class)]
final readonly class AllowAddressRequestHandler extends CommandHandler
{
    /**
     * Opens the addresses for the profile.
     */
    public function handle(Actor $actor, AddressRequest $request): AddressRequest
    {
        $request->allow($actor);

        return $request;
    }
}
