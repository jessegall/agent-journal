<?php

declare(strict_types=1);

namespace Tests\Fixtures\PasswordMarks\Sent;

use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\PasswordRequired;
use App\Engine\Bus\Command;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Contracts\Job;
use App\Mcp\JournalTool;

#[PageCommand]
#[PasswordRequired('core.words.clear')]
final readonly class ClearShelfCommand extends Command {}

final readonly class ClearShelfController
{
    public function __construct(private CommandBus $commands) {}

    public function __invoke(): void
    {
        $this->commands->dispatch(new ClearShelfCommand());
    }
}

final class ClearShelfTool extends JournalTool
{
    public function handle(CommandBus $commands): void
    {
        $commands->dispatch(new ClearShelfCommand());
    }
}

final readonly class EmptyLibraryHandler extends CommandHandler
{
    public function handle(): iterable
    {
        yield new ClearShelfCommand();
    }
}

final readonly class ClearOldShelves implements Job
{
    public function handle(CommandBus $commands): void
    {
        $commands->dispatch(new ClearShelfCommand());
    }
}
