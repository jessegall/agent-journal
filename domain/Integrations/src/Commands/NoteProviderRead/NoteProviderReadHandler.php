<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\NoteProviderRead;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Integrations\Events\ProviderReadFinished;
use Generator;

#[Handles(NoteProviderReadCommand::class)]
final readonly class NoteProviderReadHandler extends CommandHandler
{
    /**
     * Announces the ended read.
     *
     * @param  NoteProviderReadCommand  $command
     * @return Generator<int, ProviderReadFinished>
     */
    public function handle(NoteProviderReadCommand $command): Generator
    {
        yield new ProviderReadFinished($command->accountId);
    }
}
