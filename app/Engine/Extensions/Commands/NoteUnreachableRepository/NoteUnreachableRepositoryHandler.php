<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Commands\NoteUnreachableRepository;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Extensions\Models\Extension;
use Carbon\CarbonImmutable;

#[Handles(NoteUnreachableRepositoryCommand::class)]
final readonly class NoteUnreachableRepositoryHandler extends CommandHandler
{
    public function handle(NoteUnreachableRepositoryCommand $command, Extension $extension): null
    {
        $extension->noteUnreachable($command->isPressed, CarbonImmutable::now());

        return null;
    }
}
