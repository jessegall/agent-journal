<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Commands\NoteNewestVersion;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Extensions\Models\Extension;

/**
 * Keeps the newest version a look found for an extension.
 *
 * @extends Command<null>
 */
#[InternalCommand]
final readonly class NoteNewestVersionCommand extends Command
{
    public function __construct(
        #[Target(Extension::class)]
        public string $extensionId,
        public string $commit,
        public string $version,
    ) {}
}
