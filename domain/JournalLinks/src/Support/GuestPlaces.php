<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Support;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\JournalLinks\Commands\EndGuestLink\EndGuestLinkCommand;
use Domain\JournalLinks\Exceptions\GuestLinkRefused;
use Domain\JournalLinks\Models\GuestLink;
use Illuminate\Support\Collection;

/**
 * The places guest links take: five in a chat and eight in the journal, one for each that waits or is joined.
 */
final readonly class GuestPlaces
{
    public const int IN_CHAT_LIMIT = 5;

    public const int IN_JOURNAL_LIMIT = 8;

    public function __construct(private CommandBus $commands) {}

    /**
     * Ends the links whose time is up and the one that is replaced, so their places are free.
     *
     * @param  string  $inboxId
     * @param  Option<string>  $replacesLinkId
     */
    public function free(string $inboxId, Option $replacesLinkId = new None()): void
    {
        $over = GuestLink::query()->notEnded()->expired()->limit(self::IN_JOURNAL_LIMIT)->get();

        $replaced = $replacesLinkId
            ->flatMap(static fn (string $id) => GuestLink::query()->forInbox($inboxId)->notEnded()->whereKey($id)
                ->option());

        foreach ([...$over, ...$replaced] as $link) {
            $this->commands->dispatch(new EndGuestLinkCommand($link->id));
        }
    }

    /**
     * The first free place of the chat; refused when there is none.
     */
    public function inChat(string $inboxId): int
    {
        $taken = GuestLink::query()->forInbox($inboxId)->notEnded()->pluck('chat_slot');

        return self::firstFree($taken, self::IN_CHAT_LIMIT);
    }

    /**
     * The first free place of the journal; refused when there is none.
     */
    public function inJournal(): int
    {
        $taken = GuestLink::query()->notEnded()->pluck('journal_slot');

        return self::firstFree($taken, self::IN_JOURNAL_LIMIT);
    }

    /**
     * The lowest number up to the limit that is not taken.
     *
     * @param  Collection<int, int>  $taken
     * @param  int  $limit
     * @return int
     */
    private static function firstFree(Collection $taken, int $limit): int
    {
        $free = array_diff(range(1, $limit), $taken->all());

        if ($free === []) {
            throw GuestLinkRefused::full();
        }

        return min($free);
    }
}
