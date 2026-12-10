<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers\Membership;

use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Bus\Contracts\CommandBus;
use Domain\Chat\Commands\RemoveChat\RemoveChatCommand;
use Domain\Chat\Data\ChatInput;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

/**
 * @deprecated
 */
final readonly class RemoveChatController
{
    #[DispatchesCommand(RemoveChatCommand::class)]
    public function __invoke(ChatInput $input, CommandBus $commands, Redirector $redirect): RedirectResponse
    {
        $commands->run(new RemoveChatCommand($input->inboxId));

        return $redirect->route('chat.index', status: 303);
    }
}
