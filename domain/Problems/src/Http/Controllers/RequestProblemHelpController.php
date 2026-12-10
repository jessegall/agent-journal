<?php

declare(strict_types=1);

namespace Domain\Problems\Http\Controllers;

use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Responses\PageActionResponder;
use Domain\Problems\Commands\RequestProblemHelp\RequestProblemHelpCommand;
use Domain\Problems\Data\ProblemHelpAddress;
use Domain\Problems\Http\Requests\RequestProblemHelpRequest;
use Illuminate\Http\RedirectResponse;

/**
 * The owner hands a problem to an agent; the page gets back the handoff destination.
 *
 * @deprecated
 */
final readonly class RequestProblemHelpController
{
    #[DispatchesCommand(RequestProblemHelpCommand::class)]
    public function __invoke(
        RequestProblemHelpRequest $request,
        CommandBus $commands,
        PageActionResponder $responses,
    ): RedirectResponse {
        $handoffUrl = $commands->run($request->toData()->command())->map(static fn (ProblemHelpAddress $address) => $address->url);

        return $responses->backWith('problemHandoffUrl', $handoffUrl);
    }
}
