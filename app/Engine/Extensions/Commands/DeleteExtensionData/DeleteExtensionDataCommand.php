<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Commands\DeleteExtensionData;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Extensions\Models\Extension;
use App\Engine\Extensions\Resources\ExtensionResource;

/**
 * Deletes the tables of an extension that is not installed and every row that goes with it, all or nothing.
 *
 * @extends Command<ExtensionResource>
 */
#[InternalCommand]
final readonly class DeleteExtensionDataCommand extends Command
{
    public function __construct(
        #[Target(Extension::class)]
        public string $extensionId,
    ) {}
}
