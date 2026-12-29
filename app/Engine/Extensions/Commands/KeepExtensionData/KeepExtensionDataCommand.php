<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Commands\KeepExtensionData;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Extensions\Models\Extension;
use App\Engine\Extensions\Resources\ExtensionResource;
use Carbon\CarbonImmutable;

/**
 * Notes that the data of an extension that is no longer installed is kept.
 *
 * @extends Command<ExtensionResource>
 */
#[InternalCommand]
final readonly class KeepExtensionDataCommand extends Command
{
    public function __construct(
        #[Target(Extension::class)]
        public string $extensionId,
        public CarbonImmutable $now,
    ) {}
}
