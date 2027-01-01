<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Commands\TakeGuestRequest;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\JournalLinks\Enums\GuestRequestState;
use Domain\JournalLinks\Enums\GuestRequestType;
use Domain\JournalLinks\Models\GuestLine;
use Domain\JournalLinks\Models\GuestLink;
use Domain\JournalLinks\Models\GuestRequest;
use Domain\JournalLinks\Support\GuestAdmitter;
use Domain\JournalLinks\Support\GuestSeats;

#[Handles(TakeGuestRequestCommand::class)]
final readonly class TakeGuestRequestHandler extends CommandHandler
{
    public function __construct(private GuestAdmitter $admitter, private GuestSeats $seats) {}

    /**
     * Does what a waiting request asks and keeps what came of it; false when it does not wait any more.
     */
    public function handle(TakeGuestRequestCommand $command): bool
    {
        foreach (GuestRequest::query()->whereKey($command->requestId)->waiting()->option() as $request) {
            foreach (GuestLink::findById($request->link_id) as $link) {
                $request->settle($this->outcomeOf($request, $link));

                $request->ring();
            }

            return true;
        }

        return false;
    }

    /**
     * Does what the request asks of its link.
     */
    private function outcomeOf(GuestRequest $request, GuestLink $link): GuestRequestState
    {
        if ($request->type->is(GuestRequestType::Join)) {
            if ($this->admits($request, $link)) {
                return GuestRequestState::Joined;
            }

            return GuestRequestState::Refused;
        }

        if ($request->type->is(GuestRequestType::Leave)) {
            $this->seats->leave($link->inbox_id, $link->guest_actor_id);

            $link->noteLeft();

            GuestLine::dropUnused($link->inbox_id);
        } else {
            $link->notePresence();
        }

        return GuestRequestState::Done;
    }

    /**
     * Gives the session of the request a place in the chat; false when the link takes nobody any more.
     */
    private function admits(GuestRequest $request, GuestLink $link): bool
    {
        if (! $link->isJoinable()) {
            return false;
        }

        $visit = $this->admitter->visitFor(
            $link->inbox_id,
            $link->inviter_actor_id,
            $link->with_earlier,
            $request->session_digest,
        );

        foreach ($visit->filter($link->join(...)) as $claimed) {
            $this->admitter->enter($link->inbox_id, $claimed);

            return true;
        }

        return false;
    }
}
