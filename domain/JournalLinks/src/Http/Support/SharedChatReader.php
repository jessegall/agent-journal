<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Http\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\PageActionData;
use App\Http\Enums\StateTone;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\JournalLinks\Commands\LeaveJournalLink\LeaveJournalLinkCommand;
use Domain\JournalLinks\Data\SharedChatData;
use Domain\JournalLinks\Enums\JournalLinkRole;
use Domain\JournalLinks\Enums\JournalLinkStatus;
use Domain\JournalLinks\Http\Dialogs\InviteJournalDialog;
use Domain\JournalLinks\Models\JournalLink;

/**
 * Reads the chats some actors share with other journals, those that ended last.
 */
final readonly class SharedChatReader
{
    /**
     * How many chats are shown at most.
     */
    private const int LIMIT = 100;

    public function __construct(private InboxesApi $inboxes) {}

    /**
     * The chats of the actors, the newest first.
     *
     * @param  list<string>  $actorIds
     * @param  bool  $isReachable  whether other journals reach this one now
     * @return list<SharedChatData>
     */
    public function chatsOf(array $actorIds, bool $isReachable): array
    {
        $links = JournalLink::query()->letInFor($actorIds)->limit(self::LIMIT)->get()->toBase();
        $inboxIds = $links->flatMap(static fn (JournalLink $link): array => [...$link->inbox_id])->values()->all();
        $labels = $this->inboxes->findManyById($inboxIds)->pluck('label', 'id')->all();

        $chats = $links->map(static fn (JournalLink $link): SharedChatData => self::chatOf(
            $link,
            $isReachable,
            $link->inbox_id->flatMap(self::labelIn($labels, ?)),
        ));

        return $chats->sortBy(static fn (SharedChatData $chat): bool => $chat->endedAt->isDefined())->values()->all();
    }

    /**
     * The name of the chat with the id; none for one that is gone.
     *
     * @param  array<string, string>  $labels
     * @param  string  $inboxId
     * @return Option<string>
     */
    private static function labelIn(array $labels, string $inboxId): Option
    {
        return Option::fromArraysValue($labels, $inboxId);
    }

    /**
     * The chat as its line shows it.
     *
     * @param  JournalLink  $link
     * @param  bool  $isReachable
     * @param  Option<string>  $label  none for a chat that is gone
     * @return SharedChatData
     */
    private static function chatOf(
        JournalLink $link,
        bool $isReachable,
        Option $label = new None(),
    ): SharedChatData {
        $isHost = $link->role->is(JournalLinkRole::Host);
        $isConnected = $link->state->is(JournalLinkStatus::Active) && ($isReachable || ! $isHost);
        $hasEnded = $link->hasEnded();

        $state = match (true) {
            $hasEnded => 'ended',
            $isConnected => 'connected',
            default => 'offline',
        };

        $inviter = $isHost ? 'by_you' : 'by_them';
        $work = $link->is_work_allowed ? 'is_work_allowed' : 'only_talk';

        return SharedChatData::from([
            'id' => $link->id,
            'name' => $label->getOrElse($link->journal_name),
            'journal' => $link->journal_name,
            'invitedBy' => __("journal-links.shared.{$inviter}"),
            'agents' => __("journal-links.work.{$work}"),
            'state' => __("journal-links.shared.states.{$state}"),
            'tone' => match ($state) {
                'ended' => StateTone::Waiting,
                'connected' => StateTone::Good,
                default => StateTone::Warn,
            },
            'endedAt' => $link->ended_at,
            'endsAt' => $isHost && $state === 'offline' ? $link->quietEndAt() : new None(),
            'again' => Option::when($hasEnded && $isHost, PageActionData::dialog(
                __('journal-links.shared.again'),
                DialogReferenceData::forRecord(InviteJournalDialog::class, $link->id),
            )),
            'leave' => Option::when(! $hasEnded, PageActionData::ofCommand(
                __('journal-links.leave.label'),
                LeaveJournalLinkCommand::class,
                $link->id,
                ['notice' => __('journal-links.link.left')],
            )->withConfirm(__('journal-links.leave.confirm'))
                ->withConfirmLine(__('journal-links.leave.line'))
                ->asDangerous()),
        ]);
    }
}
