<?php

declare(strict_types=1);

namespace App\Http\Controllers\Agents;

use App\Agents\Commands\RetryProviderSession\RetryProviderSessionCommand;
use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Responses\PageActionResponder;
use Illuminate\Http\RedirectResponse;

/**
 * Resumes the agent's refused provider session once more through the bus and returns to the page.
 *
 * @deprecated
 */
final readonly class RetryProviderSessionController
{
    #[DispatchesCommand(RetryProviderSessionCommand::class)]
    public function __invoke(string $agent, CommandBus $commands, PageActionResponder $responses): RedirectResponse
    {
        $commands->run(new RetryProviderSessionCommand($agent));

        return $responses->back();
    }
}
