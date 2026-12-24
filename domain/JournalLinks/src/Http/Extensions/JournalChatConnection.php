<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Http\Extensions;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Data\DialogReferenceData;
use Carbon\CarbonImmutable;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\ChatConnectionSource;
use Domain\Chat\Data\ChatConnectionData;
use Domain\Chat\Data\ChatEndingData;
use Domain\Chat\Enums\ChatConnectionState;
use Domain\JournalLinks\Enums\JournalLinkState;
use Domain\JournalLinks\Enums\LinkEnding;
use Domain\JournalLinks\Enums\RemoteMemberKind;
use Domain\JournalLinks\Events\SharedChatEvent;
use Domain\JournalLinks\Http\Dialogs\InviteJournalDialog;
use Domain\JournalLinks\Models\JournalLink;
use Domain\JournalLinks\Models\RemoteMember;
use Domain\JournalLinks\Support\LinkedJournalsCache;
use Override;

/**
 * Shows in a shared chat which journal is at the other end and how the line to it is.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class JournalChatConnection implements ChatConnectionSource
{
    public function __construct(private LinkedJournalsCache $links) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function connectionOf(string $inboxId): Option
    {
        if (! $this->links->isAnyLinked()) {
            return new None();
        }

        return JournalLink::query()->forInbox($inboxId)->option()->map(self::shown(...));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function events(): array
    {
        return [SharedChatEvent::class];
    }

    /**
     * The link as its chat shows it.
     */
    private static function shown(JournalLink $link): ChatConnectionData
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
            Option::when($link->state->is(JournalLinkState::Ended), static fn (): ChatEndingData => self::ending($link)),
        );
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
