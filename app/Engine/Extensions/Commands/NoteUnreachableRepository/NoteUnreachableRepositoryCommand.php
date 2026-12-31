<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Commands\NoteUnreachableRepository;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Extensions\Models\Extension;

/**
 * Notes that the repository of an extension did not answer a look.
 *
 * @extends Command<null>
 */
#[InternalCommand]
final readonly class NoteUnreachableRepositoryCommand extends Command
{
    public function __construct(
        #[Target(Extension::class)]
        public string $extensionId,
        public bool $isPressed,
    ) {}
}
