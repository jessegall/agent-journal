<?php

declare(strict_types=1);

namespace Domain\Chat\Entries;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Domain\Chat\Data\ChatEntryData;
use Domain\Core\Inboxes\Contracts\InboxContract;

/**
 * How far a page holds the newest entries of a chat: the time from which a later read brings what changed, the facts of
 * the chat every entry shows with, such as whether its agent is away, and a key of each entry a later read makes again,
 * so one that still looks the same is not sent twice.
 */
final readonly class ChatChangeCursor
{
    /**
     * How long a change may take from the time it writes to its commit, so a read just before the commit misses none.
     */
    private const int COMMIT_DELAY_SECONDS = 45;

    /**
     * What the text of a whole cursor looks like: the chat, the time, whether its agent is away, its members and the
     * entries the page holds.
     */
    private const string PATTERN = '/^([0-9A-Za-z]{26})\|([0-9]+)\|(away|here)\|([0-9a-f]{8})\|((?:[0-9a-f]{8})*)$/';

    /**
     * The hash that makes a short key.
     */
    private const string KEY_HASH = 'xxh32';

    /**
     * How many characters a short key has.
     */
    private const int KEY_LENGTH = 8;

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
     * @param  list<string>  $heldKeys  the keys of the entries the page holds that a later read makes again
     */
    private function __construct(
        public string $inboxId,
        public CarbonImmutable $checkedAt,
        public bool $isAgentAway,
        public string $membersKey,
        private array $heldKeys = [],
    ) {}

    /**
     * The cursor of a read of the chat at the time.
     */
    public static function of(InboxContract $inbox, CarbonInterface $now, bool $isAgentAway): self
    {
        $members = $inbox->memberActorIds();

        sort($members);

        $membersKey = hash(self::KEY_HASH, implode(',', $members));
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
        if (preg_match(self::PATTERN, $text, $matches) !== 1) {
            return new None();
        }

        $checkedAt = CarbonImmutable::createFromTimestampUTC((int) $matches[2]);

        $isAgentAway = $matches[3] === self::AWAY;
        $cursor = new self($matches[1], $checkedAt, $isAgentAway, $matches[4], self::keysIn($matches[5]));

        return new Some($cursor);
    }

    /**
     * The cursor of the chat among the texts of several chats, with commas between; none when no whole one is of it.
     *
     * @param  string  $texts
     * @param  string  $inboxId
     * @return Option<self>
     */
    public static function ofChatIn(string $texts, string $inboxId): Option
    {
        $text = array_find(explode(',', $texts), self::isOfChat(?, $inboxId));

        return Option::fromValue($text)->flatMap(self::fromText(...));
    }

    /**
     * Whether the text is that of a cursor of the chat.
     */
    private static function isOfChat(string $text, string $inboxId): bool
    {
        return str_starts_with($text, $inboxId.self::SEPARATOR);
    }

    /**
     * The short keys that stand behind each other in the text.
     *
     * @return list<string>
     */
    private static function keysIn(string $text): array
    {
        if (blank($text)) {
            return [];
        }

        return str_split($text, self::KEY_LENGTH);
    }

    /**
     * The cursor of a page that holds these entries.
     *
     * @param  list<ChatEntryData>  $entries
     * @return self
     */
    public function holding(array $entries): self
    {
        return clone ($this, ['heldKeys' => array_map(self::keyOf(...), $entries)]);
    }

    /**
     * Those of the entries the page does not hold as they look now.
     *
     * @param  list<ChatEntryData>  $entries
     * @return list<ChatEntryData>
     */
    public function lackedIn(array $entries): array
    {
        return array_values(array_filter($entries, $this->lacks(...)));
    }

    /**
     * Whether the page holds no entry that looks like this one.
     */
    private function lacks(ChatEntryData $entry): bool
    {
        return ! in_array(self::keyOf($entry), $this->heldKeys, true);
    }

    /**
     * A short key of how the entry looks.
     */
    private static function keyOf(ChatEntryData $entry): string
    {
        return hash(self::KEY_HASH, $entry->toJson());
    }

    /**
     * The cursor as one text.
     */
    public function toText(): string
    {
        $agent = $this->isAgentAway ? self::AWAY : self::HERE;

        return implode(self::SEPARATOR, [
            $this->inboxId,
            $this->checkedAt->getTimestamp(),
            $agent,
            $this->membersKey,
            implode($this->heldKeys),
        ]);
    }

    /**
     * Whether the cursor of the last read is of the same chat with the same facts, so only the entries changed since
     * make the difference.
     */
    public function continues(self $lastRead): bool
    {
        return $lastRead->inboxId === $this->inboxId
            && $lastRead->isAgentAway === $this->isAgentAway
            && $lastRead->membersKey === $this->membersKey;
    }
}
