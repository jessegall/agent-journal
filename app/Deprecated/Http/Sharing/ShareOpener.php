<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Sharing;

use App\Deprecated\Bus\Contracts\Command;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Sharing\Commands\ApproveShareRequest\ApproveShareRequestCommand;
use App\Deprecated\Sharing\Commands\CreateShare\CreateShareCommand;
use App\Deprecated\Sharing\Commands\RefreshShareScope\RefreshShareScopeCommand;
use App\Deprecated\Sharing\Support\ShareSummary;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

/**
 * The owner's commands that end on one share, run through the bus, each answered by opening that share's page.
 *
 * @deprecated
 */
final readonly class ShareOpener
{
    public function __construct(
        private CommandBus $commands,
        private Redirector $redirect,
    ) {}

    public function create(CreateShareCommand $command): RedirectResponse
    {
        return $this->runAndOpen($command);
    }

    public function approve(ApproveShareRequestCommand $command): RedirectResponse
    {
        return $this->runAndOpen($command);
    }

    public function refreshScope(RefreshShareScopeCommand $command): RedirectResponse
    {
        return $this->runAndOpen($command);
    }

    /**
     * @param  Command<ShareSummary>  $command
     */
    private function runAndOpen(Command $command): RedirectResponse
    {
        $summary = $this->commands->run($command)->get();

        $address = route('sharing.share', ['share' => $summary->shareId], false);

        return $this->redirect->to($address, 303);
    }
}
