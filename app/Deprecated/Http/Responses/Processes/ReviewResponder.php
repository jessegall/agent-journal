<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Responses\Processes;

use App\Deprecated\Bus\Contracts\Command;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Bus\Contracts\CommandRefusal;
use App\Deprecated\Http\Responses\PageActionResponder;
use Illuminate\Http\RedirectResponse;

/**
 * Runs an owner's review action from a page and goes back to it; a refusal, such as a stale revision, is shown on the
 * page with the current state instead of failing the request.
 *
 * @deprecated
 */
final readonly class ReviewResponder
{
    public function __construct(private CommandBus $commands, private PageActionResponder $responses) {}

    /**
     * @param  Command<mixed>  $command
     */
    public function run(Command $command): RedirectResponse
    {
        try {
            $this->commands->run($command);
        } catch (CommandRefusal $refusal) {
            return $this->responses->back()->withErrors(['review' => $refusal->getMessage()]);
        }

        return $this->responses->back();
    }
}
