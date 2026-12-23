<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\DenyAddressRequest;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Profiles\Models\AddressRequest;

#[Handles(DenyAddressRequestCommand::class)]
final readonly class DenyAddressRequestHandler extends CommandHandler
{
    /**
     * Keeps the addresses closed.
     */
    public function handle(Actor $actor, AddressRequest $request): AddressRequest
    {
        $request->deny($actor);

        return $request;
    }
}
