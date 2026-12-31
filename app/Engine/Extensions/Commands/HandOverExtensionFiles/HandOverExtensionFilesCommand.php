<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Commands\HandOverExtensionFiles;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Extensions\Dto\HandedOverExtension;
use App\Engine\Extensions\Models\ExtensionVersion;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Carbon\CarbonImmutable;

/**
 * Hands the files of an approved version to the host updater and uses up the yes.
 *
 * @extends Command<HandedOverExtension>
 */
#[InternalCommand]
final readonly class HandOverExtensionFilesCommand extends Command
{
    /**
     * @param  string  $versionId
     * @param  CarbonImmutable  $now
     * @param  Option<string>  $changeId  the change a button approved; none for an update that takes it along
     */
    public function __construct(
        #[Target(ExtensionVersion::class)]
        public string $versionId,
        public CarbonImmutable $now,
        public Option $changeId = new None(),
    ) {}
}
