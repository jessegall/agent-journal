<?php

declare(strict_types=1);

namespace Domain\Chat\Entries;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Domain\Core\Inboxes\Contracts\InboxContract;

/**
 * How far a page holds the newest entries of a chat: the time from which a later read brings what changed, and the
 * facts of the chat every entry shows with, such as whether its agent is away.
 */
final readonly class ChatChangeCursor
{
    /**
     * How long a change may take from the time it writes to its commit, so a read just before the commit misses none.
     */
    private const int COMMIT_DELAY_SECONDS = 45;

    /**
     * What the text of a whole cursor looks like: the chat, the time, whether its agent is away and its members.
     */
    private const string PATTERN = '/^([0-9A-Za-z]{26})\|([0-9]+)\|(away|here)\|([0-9a-f]{8})$/';

    /**
     * The separator.
     */
    private const string SEPARATOR = '|';

    /**
     * The text of an agent that is away.
     */
    private const string AWAY = 'away';

    /**
     * The text of an agent that is there.
     */
    private const string HERE = 'here';

    /**
     * @param  string  $inboxId
     * @param  CarbonImmutable  $checkedAt  the time from which a later read brings what changed
     * @param  bool  $isAgentAway
     * @param  string  $membersKey  a short key of who the members are
     */
    private function __construct(
        public string $inboxId,
        public CarbonImmutable $checkedAt,
        public bool $isAgentAway,
        public string $membersKey,
    ) {}

    /**
     * The cursor of a read of the chat at the time.
     */
    public static function of(InboxContract $inbox, CarbonInterface $now, bool $isAgentAway): self
    {
        $members = $inbox->memberActorIds();

        sort($members);

        $membersKey = hash('xxh32', implode(',', $members));
        $checkedAt = CarbonImmutable::instance($now)->subSeconds(self::COMMIT_DELAY_SECONDS);

        return new self($inbox->id, $checkedAt, $isAgentAway, $membersKey);
    }

    /**
     * The cursor its text says; none for a text that is no whole cursor.
     *
     * @param  string  $text
     * @return Option<self>
     */
    public static function fromText(string $text): Option
    {
        if (preg_match(self::PATTERN, $text, $parts) !== 1) {
            return new None();
        }

        $checkedAt = CarbonImmutable::createFromTimestampUTC((int) $parts[2]);

        return new Some(new self($parts[1], $checkedAt, $parts[3] === self::AWAY, $parts[4]));
    }

    /**
     * The cursor as one text.
     */
    public function toText(): string
    {
        $agent = $this->isAgentAway ? self::AWAY : self::HERE;

        return implode(self::SEPARATOR, [$this->inboxId, $this->checkedAt->getTimestamp(), $agent, $this->membersKey]);
    }

    /**
     * Whether the earlier cursor is of the same chat with the same facts, so only the entries changed since make the
     * difference.
     */
    public function continues(self $earlier): bool
    {
        return $earlier->inboxId === $this->inboxId
            && $earlier->isAgentAway === $this->isAgentAway
            && $earlier->membersKey === $this->membersKey;
    }
}
