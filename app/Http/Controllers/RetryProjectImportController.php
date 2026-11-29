<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\CommandBus;
use App\Http\Responses\PageActionAnswers;
use App\Projects\Commands\RetryProjectImport\RetryProjectImportCommand;
use Illuminate\Http\RedirectResponse;

/**
 * Tries the owner's failed import again and returns to Connections.
 */
final readonly class RetryProjectImportController
{
    #[Dispatches(RetryProjectImportCommand::class)]
    public function __invoke(string $import, CommandBus $commands, PageActionAnswers $answers): RedirectResponse
    {
        $commands->run(new RetryProjectImportCommand($import));

        return $answers->back();
    }
}
