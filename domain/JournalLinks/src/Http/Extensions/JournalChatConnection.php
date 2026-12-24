<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Http\Extensions;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\PageActionData;
use Carbon\CarbonImmutable;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\ChatConnectionSource;
use Domain\Chat\Data\ChatConnectionData;
use Domain\Chat\Data\ChatEndingData;
use Domain\Chat\Data\ChatHeldMessageData;
use Domain\Chat\Data\ChatWorkOptionData;
use Domain\Chat\Enums\ChatConnectionState;
use Domain\Core\Agents\Commands\AnswerWaitingMessages\AnswerWaitingMessagesCommand;
use Domain\Core\Agents\Contracts\HeldMessageReader;
use Domain\Core\Inboxes\Events\MessageEvent;
use Domain\JournalLinks\Commands\ChangeLinkWork\ChangeLinkWorkCommand;
use Domain\JournalLinks\Enums\JournalLinkStatus;
use Domain\JournalLinks\Enums\LinkEnding;
use Domain\JournalLinks\Events\SharedChatEvent;
use Domain\JournalLinks\Http\Dialogs\InviteJournalDialog;
use Domain\JournalLinks\Models\JournalLink;
use Domain\JournalLinks\Models\RemoteMember;
use Domain\JournalLinks\Policies\JournalLinkPolicy;
use Domain\JournalLinks\Support\LinkedJournalsCache;
use Override;

/**
 * Shows in a shared chat which journal is at the other end and how the line to it is.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class JournalChatConnection implements ChatConnectionSource
{
    public function __construct(
        private LinkedJournalsCache $links,
        private HeldMessageReader $held,
        private CurrentActor $current,
        private JournalLinkPolicy $policy,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function connectionOf(string $inboxId): Option
    {
        return $this->linkOf($inboxId)->map($this->shown(...));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function eventsOf(string $inboxId): array
    {
        if ($this->linkOf($inboxId)->isEmpty()) {
            return [];
        }

        return [SharedChatEvent::class, MessageEvent::class];
    }

    /**
     * The link of the chat; none for a chat that stands only here.
     *
     * @param  string  $inboxId
     * @return Option<JournalLink>
     */
    private function linkOf(string $inboxId): Option
    {
        if (! $this->links->isAnyLinked()) {
            return new None();
        }

        return JournalLink::query()->forInbox($inboxId)->option();
    }

    /**
     * The link as its chat shows it.
     */
    private function shown(JournalLink $link): ChatConnectionData
    {
        $isAway = $link->state->is(JournalLinkStatus::Away);
        $heldMessages = $link->inbox_id->flatMap($this->held->heldIn(...));

        return ChatConnectionData::from([
            'name' => $link->journal_name,
            'state' => self::stateOf($link),
            'since' => $link->last_contact_at->filter(static fn (): bool => $isAway)->map(self::isoTime(...)),
            'waitingIds' => self::waitingIdsOf($link),
            'held' => $heldMessages->map(self::heldMessage($link, ?)),
            'workOptions' => $this->workOptionsOf($link),
            'ending' => new Some($link)->filter(self::hasEnded(...))->map(self::ending(...)),
        ]);
    }

    /**
     * Whether the link is over for good.
     */
    private static function hasEnded(JournalLink $link): bool
    {
        return $link->state->is(JournalLinkStatus::Ended);
    }

    /**
     * How the line is, as a chat shows it.
     */
    private static function stateOf(JournalLink $link): ChatConnectionState
    {
        return match ($link->state) {
            JournalLinkStatus::Away => ChatConnectionState::Away,
            JournalLinkStatus::Ended => ChatConnectionState::Ended,
            default => ChatConnectionState::Connected,
        };
    }

    /**
     * The messages that wait for the other journal; none while it is there.
     *
     * @param  JournalLink  $link
     * @return list<string>
     */
    private static function waitingIdsOf(JournalLink $link): array
    {
        if ($link->state->isNot(JournalLinkStatus::Away)) {
            return [];
        }

        return $link->waitingMessageIds();
    }

    /**
     * What the agents here may do in the chat, with the one that holds; empty for who cannot choose it.
     *
     * @param  JournalLink  $link
     * @return list<ChatWorkOptionData>
     */
    private function workOptionsOf(JournalLink $link): array
    {
        if (! $this->policy->update($this->current->actor(), $link)) {
            return [];
        }

        return [
            self::workOption($link, false, __('journal-links.work.only_talk')),
            self::workOption($link, true, __('journal-links.work.may_work')),
        ];
    }

    /**
     * One of both, with the action that chooses it.
     */
    private static function workOption(JournalLink $link, bool $isWorkAllowed, string $label): ChatWorkOptionData
    {
        return ChatWorkOptionData::from([
            'action' => PageActionData::ofCommand($label, ChangeLinkWorkCommand::class, $link->id, [
                'isWorkAllowed' => (int) $isWorkAllowed,
            ]),
            'isChosen' => $link->is_work_allowed === $isWorkAllowed,
        ]);
    }

    /**
     * The message that waits for the user, with the button that lets the agents answer it.
     */
    private static function heldMessage(JournalLink $link, string $messageId): ChatHeldMessageData
    {
        $label = __('journal-links.held.answer');
        $inboxId = $link->inbox_id->get();

        return ChatHeldMessageData::from([
            'messageId' => $messageId,
            'answer' => PageActionData::ofCommand($label, AnswerWaitingMessagesCommand::class, $inboxId),
        ]);
    }

    /**
     * How the shared chat ended.
     */
    private static function ending(JournalLink $link): ChatEndingData
    {
        $why = $link->ending->getOrElse(LinkEnding::There);
        $isTimeShown = $why->isNot(LinkEnding::Quiet);

        return ChatEndingData::from([
            'text' => match ($why) {
                LinkEnding::Here => __('journal-links.ending.here'),
                LinkEnding::There => __('journal-links.ending.there', ['name' => self::nameOf($link)]),
                LinkEnding::Quiet => __('journal-links.ending.quiet'),
            },
            'at' => $link->ended_at->filter(static fn (): bool => $isTimeShown)->map(self::isoTime(...)),
            'actionLabel' => __('journal-links.ending.again'),
            'dialog' => DialogReferenceData::to(InviteJournalDialog::class),
        ]);
    }

    /**
     * Who left: the first person of the other journal, else the journal itself.
     */
    private static function nameOf(JournalLink $link): string
    {
        return $link->firstPerson()
            ->map(static fn (RemoteMember $member): string => $member->name)
            ->getOrElse($link->journal_name);
    }

    /**
     * The time as the page reads it.
     */
    private static function isoTime(string $at): string
    {
        return CarbonImmutable::parse($at)->toIso8601String();
    }
}
