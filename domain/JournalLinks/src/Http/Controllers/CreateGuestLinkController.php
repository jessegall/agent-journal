<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Http\Controllers;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Contracts\CommandBus;
use App\Http\Responses\Contracts\PageActionResponder;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\JournalLinks\Commands\CreateGuestLink\CreateGuestLinkCommand;
use Domain\JournalLinks\Http\Requests\GuestLinkStoreRequest;
use Illuminate\Http\RedirectResponse;

/**
 * Makes a guest link of a chat, or replaces one.
 */
#[Policy(Inbox::class, Authorize::Update)]
final readonly class CreateGuestLinkController
{
    public const string ANSWER = 'guestLink';

    public function __construct(private CommandBus $commands, private PageActionResponder $responder) {}

    public function __invoke(GuestLinkStoreRequest $request, string $inbox): RedirectResponse
    {
        $receipt = $this->commands->dispatch(new CreateGuestLinkCommand($inbox, $request->requested()));

        return $this->responder->backWithValue(self::ANSWER, $receipt);
    }
}
