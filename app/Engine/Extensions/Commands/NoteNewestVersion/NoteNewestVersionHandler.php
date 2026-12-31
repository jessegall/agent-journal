<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Commands\NoteNewestVersion;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Extensions\Models\Extension;
use App\Engine\Git\Dto\RepositoryVersion;
use Carbon\CarbonImmutable;

#[Handles(NoteNewestVersionCommand::class)]
final readonly class NoteNewestVersionHandler extends CommandHandler
{
    public function handle(NoteNewestVersionCommand $command, Extension $extension): null
    {
        $newest = new RepositoryVersion($command->version, $command->commit);

        $extension->noteNewestVersion($newest, CarbonImmutable::now());

        return null;
    }
}
