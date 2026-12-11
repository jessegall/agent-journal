<?php

declare(strict_types=1);

namespace Tests\Fixtures\WritesOutsideHandlers;

use App\Engine\Bus\CommandHandler;

final readonly class CreateShelfHandler extends CommandHandler
{
    public function __construct(private Bus $commands) {}

    public function handle(string $label): void
    {
        $this->commands->dispatch(new CreateShelfCommand($label));
        $this->commands->dispatch(new CreateShelfCommand($label));
    }
}
