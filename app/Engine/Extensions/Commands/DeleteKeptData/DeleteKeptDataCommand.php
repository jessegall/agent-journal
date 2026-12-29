<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Commands\DeleteKeptData;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Extensions\Models\Extension;

/**
 * Has the kept data of an extension deleted. Only the route that asks for the password sends it.
 *
 * @extends Command<null>
 */
#[InternalCommand]
final readonly class DeleteKeptDataCommand extends Command implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Extension::class)]
        public string $extensionId,
        public bool $backsUp,
    ) {}
}
