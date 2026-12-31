<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Commands\InstallExtension;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Extensions\Models\ExtensionVersion;

/**
 * Has one version of an extension installed. Only the route that asks for the password sends it, and the command an
 * administrator runs on the server.
 *
 * @extends Command<null>
 */
#[InternalCommand]
final readonly class InstallExtensionCommand extends Command implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(ExtensionVersion::class)]
        public string $versionId,
    ) {}
}
