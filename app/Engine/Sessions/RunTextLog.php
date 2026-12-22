<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Drivers\Enums\DriverTextType;
use App\Engine\Options\Option;
use App\Engine\Sessions\Contracts\TurnTextReceiver;
use App\Engine\Sessions\Data\RunTextPieceData;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Dto\TurnTextPiece;
use Carbon\CarbonImmutable;
use Closure;
use Generator;
use Illuminate\Cache\CacheManager;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Override;

/**
 * Keeps the texts an agent in a terminal wrote since its last message, and passes each piece on to the receivers.
 */
final readonly class RunTextLog implements Contracts\RunTextLog
{
    /**
     * How long the texts of a run are kept after the last piece, in seconds.
     */
    private const int KEPT_SECONDS_LIMIT = 86_400;

    /**
     * How long a piece waits for another of the same run to be kept, and holds the lock at most.
     */
    private const int STORE_SECONDS_LIMIT = 5;

    /**
     * How long a hook waits to write the texts, in seconds. It holds rows of the database while it waits, which the one
     * that writes now may need itself.
     */
    private const int WRITE_SECONDS_LIMIT = 1;

    public function __construct(private CacheManager $cache, private Journal $journal) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function add(RunOrigin $origin, RunTextPieceData $piece): void
    {
        if (! $this->store($origin, $piece)) {
            return;
        }

        $texts = $this->writtenIn($origin);
        $text = $texts[$piece->textId];
        $isInMessage = ($this->lengthsInMessagesOf($origin)[$piece->textId] ?? 0) === strlen($text);

        if ($isInMessage || ! MessageKeyFilter::allows($text)) {
            return;
        }

        $number = (int) array_search($piece->textId, array_keys($texts), true) + 1;

        foreach (Option::fromValue($piece->words) as $words) {
            $next = new TurnTextPiece(DriverTextType::Reply, $number, $piece->index + 1, $words);

            foreach ($this->receivers() as $receiver) {
                $receiver->receive($origin, $next);
            }
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function keep(RunOrigin $origin, RunTextPieceData $piece): void
    {
        $this->store($origin, $piece);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function textsOf(RunOrigin $origin): array
    {
        $lengths = $this->lengthsInMessagesOf($origin);
        $texts = [];

        foreach (array_filter($this->writtenIn($origin), MessageKeyFilter::allows(...)) as $textId => $text) {
            $texts[] = trim(substr($text, $lengths[$textId] ?? 0));
        }

        // The driver may show the words a turn closed with only after the turn ended.
        $closingWords = $this->cache->get(self::closingKeyOf($origin), '');

        return array_values(array_diff(array_filter($texts, self::isWritten(...)), [$closingWords]));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function textsWith(RunOrigin $origin, array $told): array
    {
        $new = array_filter($this->newOf($origin, $told), MessageKeyFilter::allows(...));

        return [...$this->textsOf($origin), ...array_values($new)];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function writeUnwritten(RunOrigin $origin, Closure $write): void
    {
        $lock = $this->cache->lock(self::piecesKeyOf($origin).':lock', self::STORE_SECONDS_LIMIT);

        $lock->block(self::STORE_SECONDS_LIMIT, function () use ($origin, $write): void {
            $lengths = array_map(strlen(...), $this->writtenIn($origin));
            $texts = $this->textsOf($origin);

            if ($texts === [] || ! $write($texts, $this->firstWrittenAtOf($origin))) {
                return;
            }

            $this->cache->put(self::lengthsKeyOf($origin), $lengths, self::KEPT_SECONDS_LIMIT);

            $this->forgetShown($origin);
        });
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function whileLocked(RunOrigin $origin, Closure $steps): Generator
    {
        $lock = $this->cache->lock(self::piecesKeyOf($origin).':lock', self::STORE_SECONDS_LIMIT);

        try {
            $lock->block(self::WRITE_SECONDS_LIMIT);
        } catch (LockTimeoutException) {
            return;
        }

        try {
            yield from $steps();
        } finally {
            $lock->release();
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function markWritten(RunOrigin $origin, array $told = []): void
    {
        $lengths = array_map(strlen(...), $this->writtenIn($origin));

        $this->cache->put(self::lengthsKeyOf($origin), $lengths, self::KEPT_SECONDS_LIMIT);

        $awaited = $this->newOf($origin, $told);
        $known = [...$this->toldOf($origin), ...array_fill_keys(array_keys($told), ''), ...$awaited];

        $this->cache->put(self::toldKeyOf($origin), $known, self::KEPT_SECONDS_LIMIT);

        $this->forgetShown($origin);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function lengthsInMessagesOf(RunOrigin $origin): array
    {
        return $this->cache->get(self::lengthsKeyOf($origin), []);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function unwrittenPartOf(RunOrigin $origin, string $closingWords): string
    {
        $texts = $this->writtenIn($origin);

        if ($texts === []) {
            return $closingWords;
        }

        $length = $this->lengthsInMessagesOf($origin)[array_key_last($texts)] ?? 0;
        $written = trim(substr(array_last($texts), 0, $length));

        if (! str_starts_with($closingWords, $written)) {
            return $closingWords;
        }

        return trim(substr($closingWords, strlen($written)));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function clear(RunOrigin $origin): void
    {
        $this->cache->forget(self::keyOf($origin));
        $this->cache->forget(self::piecesKeyOf($origin));
        $this->cache->forget(self::lengthsKeyOf($origin));
        $this->cache->forget(self::toldKeyOf($origin));

        $this->forgetShown($origin);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function close(RunOrigin $origin, string $closingWords): void
    {
        $this->clear($origin);

        $this->cache->put(self::closingKeyOf($origin), trim($closingWords), self::KEPT_SECONDS_LIMIT);
    }

    /**
     * The reported texts that are new here: not reported before, not what the turn before closed with, and not added
     * already, whole or up to where it is.
     *
     * @param  RunOrigin  $origin
     * @param  array<string, string>  $told
     * @return array<string, string>
     */
    private function newOf(RunOrigin $origin, array $told): array
    {
        $added = array_filter(array_map(trim(...), $this->writtenIn($origin)), self::isWritten(...));

        $texts = array_filter(
            array_map(trim(...), array_diff_key($told, $this->toldOf($origin))),
            self::isWritten(...),
        );

        $closingWords = $this->cache->get(self::closingKeyOf($origin), '');

        return array_filter(
            array_diff($texts, [$closingWords]),
            static fn (string $text): bool => ! array_any(
                $added,
                static fn (string $start): bool => str_starts_with($text, $start),
            ),
        );
    }

    /**
     * Counts the added text as one that stands in a message when the driver reported it before; the whole text is
     * awaited no longer.
     */
    private function noteTold(RunOrigin $origin, string $textId, string $text): void
    {
        $told = $this->toldOf($origin);

        $id = array_find_key(
            $told,
            static fn (string $whole): bool => Option::fromValue($whole)->isDefined()
                && str_starts_with($whole, trim($text)),
        );

        if ($id === null) {
            return;
        }

        $lengths = [
            ...$this->lengthsInMessagesOf($origin),
            $textId => strlen($text),
        ];

        $this->cache->put(self::lengthsKeyOf($origin), $lengths, self::KEPT_SECONDS_LIMIT);

        if ($told[$id] === trim($text)) {
            $this->cache->put(self::toldKeyOf($origin), [
                ...$told,
                $id => '',
            ], self::KEPT_SECONDS_LIMIT);
        }
    }

    /**
     * Has those who show what the run writes let go of it, as a message holds it.
     */
    private function forgetShown(RunOrigin $origin): void
    {
        foreach ($this->receivers() as $receiver) {
            $receiver->forget($origin);
        }
    }

    /**
     * Those who show what an agent writes.
     *
     * @return list<TurnTextReceiver>
     */
    private function receivers(): array
    {
        return $this->journal->extensions()->implementing(TurnTextReceiver::class)->make();
    }

    /**
     * The texts of the run so far, by the driver's own id of each, in the order they were written.
     *
     * @param  RunOrigin  $origin
     * @return array<string, string>
     */
    private function writtenIn(RunOrigin $origin): array
    {
        return $this->cache->get(self::keyOf($origin), []);
    }

    /**
     * The texts the driver reported, by its id of each; empty for one that is awaited no longer.
     *
     * @param  RunOrigin  $origin
     * @return array<string, string>
     */
    private function toldOf(RunOrigin $origin): array
    {
        return $this->cache->get(self::toldKeyOf($origin), []);
    }

    /**
     * The cache key of what the run's last turn closed with.
     */
    private static function closingKeyOf(RunOrigin $origin): string
    {
        return "run-texts-closing:{$origin->runId}";
    }

    /**
     * The cache key of the texts the driver reported.
     */
    private static function toldKeyOf(RunOrigin $origin): string
    {
        return "run-texts-told:{$origin->runId}";
    }

    /**
     * The cache key of how much of the texts of a run stands in messages.
     */
    private static function lengthsKeyOf(RunOrigin $origin): string
    {
        return "run-texts-written:{$origin->runId}";
    }

    /**
     * The cache key of the texts of a run.
     */
    private static function keyOf(RunOrigin $origin): string
    {
        return "run-texts:{$origin->runId}";
    }

    /**
     * The key of the pieces of the run's texts, by text and by their place in it.
     */
    private static function piecesKeyOf(RunOrigin $origin): string
    {
        return "run-text-pieces:{$origin->runId}";
    }

    /**
     * Keeps the piece in its place in its text, one at a time for the run, and the text as its pieces read in order: a
     * piece that came already changes nothing, and one that comes late still stands where it belongs.
     *
     * @param  RunOrigin  $origin
     * @param  RunTextPieceData  $piece
     * @return bool whether the piece was new
     */
    private function store(RunOrigin $origin, RunTextPieceData $piece): bool
    {
        $lock = $this->cache->lock(self::piecesKeyOf($origin).':lock', self::STORE_SECONDS_LIMIT);

        return $lock->block(self::STORE_SECONDS_LIMIT, function () use ($origin, $piece): bool {
            $pieces = $this->cache->get(self::piecesKeyOf($origin), []);

            if (isset($pieces[$piece->textId][$piece->index])) {
                return false;
            }

            $pieces[$piece->textId][$piece->index] = $piece->words;

            ksort($pieces[$piece->textId]);

            foreach ($piece->writtenMoment() as $moment) {
                $this->keepWrittenAt($origin, $piece->textId, $moment);
            }

            $texts = $this->writtenIn($origin);

            $texts[$piece->textId] = implode($pieces[$piece->textId]);

            $this->cache->put(self::piecesKeyOf($origin), $pieces, self::KEPT_SECONDS_LIMIT);
            $this->cache->put(self::keyOf($origin), $texts, self::KEPT_SECONDS_LIMIT);

            $this->noteTold($origin, $piece->textId, $texts[$piece->textId]);

            return true;
        });
    }

    /**
     * Keeps when the driver wrote the text, by the first piece that says so.
     */
    private function keepWrittenAt(RunOrigin $origin, string $textId, CarbonImmutable $moment): void
    {
        $times = $this->cache->get(self::timesKeyOf($origin), []);

        $times[$textId] ??= $moment->toIso8601String();

        $this->cache->put(self::timesKeyOf($origin), $times, self::KEPT_SECONDS_LIMIT);
    }

    /**
     * When the driver wrote the first of the texts that stand in no message yet; none when it did not say.
     *
     * @param  RunOrigin  $origin
     * @return Option<CarbonImmutable>
     */
    private function firstWrittenAtOf(RunOrigin $origin): Option
    {
        $lengths = $this->lengthsInMessagesOf($origin);
        $times = $this->cache->get(self::timesKeyOf($origin), []);

        $unwritten = array_filter(
            $this->writtenIn($origin),
            static fn (string $text, string $textId): bool => self::isWritten(trim(substr($text, $lengths[$textId] ?? 0))),
            ARRAY_FILTER_USE_BOTH,
        );

        $moments = array_values(array_intersect_key($times, $unwritten));

        return Option::fromValue($moments === [] ? null : min($moments))->map(CarbonImmutable::parse(...));
    }

    /**
     * The key of when the driver wrote each of the run's texts, by its id of each.
     */
    private static function timesKeyOf(RunOrigin $origin): string
    {
        return "run-text-times:{$origin->runId}";
    }

    /**
     * Whether a text holds anything; a text such as "0" does.
     */
    private static function isWritten(string $text): bool
    {
        return Option::fromValue($text)->isDefined();
    }
}
