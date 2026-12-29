<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Commands\KeepExtensionVersion;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Command;
use App\Engine\Extensions\Dto\CreateExtensionData;
use App\Engine\Extensions\Dto\CreateExtensionVersionData;
use App\Engine\Extensions\Resources\ExtensionVersionResource;

/**
 * Keeps a version of an extension that was fetched and checked, with the extension at its first look.
 *
 * @extends Command<ExtensionVersionResource>
 */
#[InternalCommand]
final readonly class KeepExtensionVersionCommand extends Command
{
    public function __construct(
        public CreateExtensionData $extension,
        public CreateExtensionVersionData $version,
    ) {}
}
