<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Commands\HandOverExtensionRemoval;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Extensions\Dto\HandedOverRemoval;
use App\Engine\Extensions\Models\Extension;
use Carbon\CarbonImmutable;

/**
 * Gives the host updater what to take away and uses up the yes.
 *
 * @extends Command<HandedOverRemoval>
 */
#[InternalCommand]
final readonly class HandOverExtensionRemovalCommand extends Command
{
    public function __construct(
        #[Target(Extension::class)]
        public string $extensionId,
        public string $changeId,
        public CarbonImmutable $now,
    ) {}
}
