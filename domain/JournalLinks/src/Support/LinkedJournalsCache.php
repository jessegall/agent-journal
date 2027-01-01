<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Support;

use App\Engine\Domains\QueryPlans\Attributes\ReadsWholeTable;
use Closure;
use Domain\JournalLinks\Models\Guest;
use Domain\JournalLinks\Models\JournalLink;
use Domain\JournalLinks\Models\RemoteMember;
use Illuminate\Cache\CacheManager;
use Illuminate\Container\Attributes\Scoped;

/**
 * Keeps whether this journal ever shared a chat with another one, so a journal that never did pays nothing for each
 * message.
 */
#[Scoped]
#[ReadsWholeTable('it only asks whether a row exists', ['remote_members', 'journal_guests'])]
final readonly class LinkedJournalsCache
{
    /**
     * Counts the new links. An answer is kept under the count it was read at, so one read before a change never counts
     * after it.
     */
    private const string CHANGES_KEY = 'linked-journals:changes';

    /**
     * How long an answer is kept at most, in seconds.
     */
    private const int KEPT_SECONDS_LIMIT = 600;

    public function __construct(private CacheManager $cache) {}

    /**
     * Whether anybody from outside ever took part: there is a link, also one that ended, or a guest.
     */
    public function isAnyLinked(): bool
    {
        return $this->answer('any', fn (): bool => JournalLink::query()->exists() || $this->hasGuests());
    }

    /**
     * Whether anybody of a linked journal ever took part.
     */
    public function hasMembers(): bool
    {
        return in_array('member', $this->people(), true);
    }

    /**
     * Whether anybody ever joined a chat by a guest link.
     */
    public function hasGuests(): bool
    {
        return in_array('guest', $this->people(), true);
    }

    /**
     * Forgets the answers after a link, a member or a guest was made.
     */
    public function forget(): void
    {
        $this->cache->memo()->increment(self::CHANGES_KEY);
    }

    /**
     * The answer under the name as it stands since the last one came, asked of the cache once in a request or job.
     *
     * @param  string  $name
     *
     * @template TValue of bool|list<string>
     *
     * @param  Closure(): TValue  $ask
     * @return TValue
     */
    private function answer(string $name, Closure $ask): bool|array
    {
        $cache = $this->cache->memo();
        // Incrementing by zero creates the counter only if no writer already did.
        $changes = (int) $cache->get(
            self::CHANGES_KEY,
            static fn (): int => (int) $cache->increment(self::CHANGES_KEY, 0),
        );

        return $cache->remember("linked-journals:{$name}:{$changes}", self::KEPT_SECONDS_LIMIT, $ask);
    }

    /**
     * The kinds of people who joined from elsewhere, one row at most for each kind.
     *
     * @return list<string>
     */
    private function people(): array
    {
        return $this->answer('people', self::readPeople(...));
    }

    /**
     * One entry for each kind of outsider that has joined.
     *
     * @return list<string>
     */
    private static function readPeople(): array
    {
        $members = RemoteMember::queryUnder(JournalLink::query())->selectRaw("'member' as kind")->limit(1);
        $guests = Guest::query()->selectRaw("'guest' as kind")->limit(1);

        /**
         * @var list<string> $people
         */
        $people = $members->toBase()->unionAll($guests->toBase())->pluck('kind')->values()->all();

        return $people;
    }
}
