<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers;

use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Bus\Contracts\CommandBus;
use Domain\Chat\Commands\UndockSource\UndockSourceCommand;
use Domain\Chat\Data\UndockInput;
use Domain\Chat\Support\Cards\DockIdentity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

/**
 * @deprecated
 */
final readonly class UndockController
{
    /**
     * Undocks the entry from the chat the inbox names; the source itself stays as it is.
     */
    #[DispatchesCommand(UndockSourceCommand::class)]
    public function __invoke(
        UndockInput $input,
        CommandBus $commands,
        Redirector $redirect,
    ): RedirectResponse {
        $source = new DockIdentity($input->type, $input->id);
        $commands->run(new UndockSourceCommand($input->inboxId, $input->entryId, $source));

        $home = $redirect->getUrlGenerator()->route('home', absolute: false);

        // The page that showed the dock, Home or Chat's own, is shown again on the same dock page.
        return $redirect->back(303, [], $home);
    }
}
