<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Commands\HandOverExtensionFiles;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Extensions\Dto\HandedOverExtension;
use App\Engine\Extensions\Models\ExtensionVersion;
use Carbon\CarbonImmutable;

/**
 * Hands the files of an approved version to the host updater and uses up the yes.
 *
 * @extends Command<HandedOverExtension>
 */
#[InternalCommand]
final readonly class HandOverExtensionFilesCommand extends Command
{
    public function __construct(
        #[Target(ExtensionVersion::class)]
        public string $versionId,
        public CarbonImmutable $now,
    ) {}
}
