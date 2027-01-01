<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Support;

use App\Engine\Background\Contracts\BackgroundWork;
use App\Engine\Bus\Contracts\CommandBus;
use Domain\JournalLinks\Commands\EndGuestLink\EndGuestLinkCommand;
use Domain\JournalLinks\Commands\TakeGuestRequest\TakeGuestRequestCommand;
use Domain\JournalLinks\Models\GuestLink;
use Domain\JournalLinks\Models\GuestRequest;
use Override;

/**
 * Hands what guests ask to the journal, and ends the visits whose time is up.
 */
final readonly class GuestRequestDispatcher implements BackgroundWork
{
    /**
     * How many of each are handed out in one round.
     */
    private const int MOST_PER_ROUND = 10;

    public function __construct(private CommandBus $commands) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function run(): void
    {
        foreach (GuestRequest::query()->waiting()->limit(self::MOST_PER_ROUND)->get() as $request) {
            $this->commands->dispatch(new TakeGuestRequestCommand($request->id));
        }

        foreach (GuestLink::query()->notEnded()->expired()->limit(self::MOST_PER_ROUND)->get() as $link) {
            $this->commands->dispatch(new EndGuestLinkCommand($link->id));
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function stop(): void {}
}
