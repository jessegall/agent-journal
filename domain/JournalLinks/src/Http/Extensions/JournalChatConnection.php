<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Http\Extensions;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\None;
use App\Engine\Options\Option;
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
use Domain\JournalLinks\Enums\JournalLinkState;
use Domain\JournalLinks\Enums\LinkEnding;
use Domain\JournalLinks\Enums\RemoteMemberKind;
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
        return $this->linkOf($inboxId)
            ->map(static fn (): array => [SharedChatEvent::class, MessageEvent::class])
            ->getOrElse([]);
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
        $isAway = $link->state->is(JournalLinkState::Away);

        return new ChatConnectionData(
            $link->journal_name,
            match ($link->state) {
                JournalLinkState::Away => ChatConnectionState::Away,
                JournalLinkState::Ended => ChatConnectionState::Ended,
                default => ChatConnectionState::Connected,
            },
            $link->heard_at->filter(static fn (): bool => $isAway)->map(self::moment(...)),
            $isAway ? $link->waitingMessageIds() : [],
            $link->inbox_id->flatMap($this->held->heldIn(...))->map(
                static fn (string $messageId): ChatHeldMessageData => self::heldMessage($link, $messageId),
            ),
            $this->policy->update($this->current->actor(), $link) ? self::workOptionsOf($link) : [],
            Option::when($link->state->is(JournalLinkState::Ended), static fn (): ChatEndingData => self::ending($link)),
        );
    }

    /**
     * What the agents here may do in the chat, with the one that holds.
     *
     * @param  JournalLink  $link
     * @return list<ChatWorkOptionData>
     */
    private static function workOptionsOf(JournalLink $link): array
    {
        return [
            self::workOption($link, false, __('journal-links.work.only_talk')),
            self::workOption($link, true, __('journal-links.work.may_work')),
        ];
    }

    /**
     * One of both, with the action that chooses it.
     */
    private static function workOption(JournalLink $link, bool $mayWork, string $label): ChatWorkOptionData
    {
        $action = PageActionData::ofCommand($label, ChangeLinkWorkCommand::class, $link->id, [
            'mayWork' => (int) $mayWork,
        ]);

        return new ChatWorkOptionData($action, $link->may_work === $mayWork);
    }

    /**
     * The message that waits for the user, with the button that lets the agents answer it.
     */
    private static function heldMessage(JournalLink $link, string $messageId): ChatHeldMessageData
    {
        return new ChatHeldMessageData($messageId, PageActionData::ofCommand(
            __('journal-links.held.answer'),
            AnswerWaitingMessagesCommand::class,
            $link->inbox_id->get(),
        ));
    }

    /**
     * How the shared chat ended.
     */
    private static function ending(JournalLink $link): ChatEndingData
    {
        $why = $link->ending->getOrElse(LinkEnding::There);

        return new ChatEndingData(
            match ($why) {
                LinkEnding::Here => __('journal-links.ending.here'),
                LinkEnding::There => __('journal-links.ending.there', ['name' => self::nameOf($link)]),
                LinkEnding::Quiet => __('journal-links.ending.quiet'),
            },
            $link->ended_at->filter(static fn (): bool => $why->isNot(LinkEnding::Quiet))->map(self::moment(...)),
            __('journal-links.ending.again'),
            DialogReferenceData::to(InviteJournalDialog::class),
        );
    }

    /**
     * Who left: the first person of the other journal, else the journal itself.
     */
    private static function nameOf(JournalLink $link): string
    {
        return $link->members()
            ->where('kind', RemoteMemberKind::User)
            ->oldest('id')
            ->option()
            ->map(static fn (RemoteMember $member): string => $member->name)
            ->getOrElse($link->journal_name);
    }

    /**
     * The moment as the page reads it.
     */
    private static function moment(string $at): string
    {
        return CarbonImmutable::parse($at)->toIso8601String();
    }
}
