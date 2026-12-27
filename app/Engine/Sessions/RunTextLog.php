<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Drivers\Enums\DriverTextType;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Contracts\TurnTextReceiver;
use App\Engine\Sessions\Data\RunTextPieceData;
use App\Engine\Sessions\Data\StoppedTextData;
use App\Engine\Sessions\Data\WaitingTextsData;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Dto\TurnTextPiece;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Closure;
use Generator;
use Illuminate\Cache\CacheManager;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Str;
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

    /**
     * The form of a time that is compared as text.
     */
    private const string TIME_FORMAT = 'Y-m-d\TH:i:s.v\Z';

    /**
     * What stands for a reported text that was added whole since.
     */
    private const string AWAITED_NO_LONGER = '';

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
        // The driver may show the words a turn closed with only after the turn ended.
        $closingWords = $this->cache->get(self::closingKeyOf($origin), '');
        $open = array_diff($this->filledTextsOf($origin), [$closingWords]);

        return array_values($open);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function noteTool(
        RunOrigin $origin,
        array $reported,
        bool $isWork,
        Option $reportedAt = new None(),
        Option $calledAt = new None(),
    ): void {
        $this->whileFree($origin, function () use ($origin, $reported, $isWork, $reportedAt, $calledAt): void {
            $before = $this->waitingIn($origin);

            foreach (array_keys(array_diff_key($reported, $before->reported)) as $textId) {
                $reportedAt->map($this->keepWrittenAt($origin, $textId, ?));
            }

            $this->keepWaiting($origin, $before->withReported($reported));

            $now = self::timeOf($calledAt->getOrElse(CarbonImmutable::now()));
            $texts = $this->textsOf($origin);
            $waiting = $this->waitingIn($origin);

            $writtenAt = $this->earliestTimeOf($origin, $reportedAt);

            $rests = $waiting->openOf($this->restsIn($origin));

            $this->keepWaiting(
                $origin,
                $waiting->withStaying($rests, $writtenAt)->afterTool($isWork, $texts, $writtenAt, $now),
            );
        });
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function noteStop(RunOrigin $origin, CarbonImmutable $stoppedAt): void
    {
        $this->whileFree($origin, function () use ($origin, $stoppedAt): void {
            $this->keepWaiting($origin, $this->waitingIn($origin)->withStop(self::timeOf($stoppedAt)));
        });
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function noteReply(RunOrigin $origin, array $reported, Option $calledAt = new None()): void
    {
        $this->whileFree($origin, function () use ($origin, $reported, $calledAt): void {
            $this->keepWaiting($origin, $this->waitingIn($origin)->withReported($reported));

            $waiting = $this->waitingIn($origin);

            $replaced = $waiting->openOf($this->textsOf($origin));

            $this->markWritten($origin, $replaced);

            $now = self::timeOf($calledAt->getOrElse(CarbonImmutable::now()));

            $this->keepWaiting($origin, $this->waitingIn($origin)->afterReply($now));
        });
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function noteReport(RunOrigin $origin, array $reported, Option $calledAt = new None()): void
    {
        $this->whileFree($origin, function () use ($origin, $reported, $calledAt): void {
            $this->keepWaiting($origin, $this->waitingIn($origin)->withReported($reported));

            $this->markWritten($origin, $this->textsOf($origin));

            $now = self::timeOf($calledAt->getOrElse(CarbonImmutable::now()));

            $this->keepWaiting($origin, $this->waitingIn($origin)->afterReport($now));
        });
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function letGo(RunOrigin $origin, string $closingWords): void
    {
        $this->whileFree($origin, function () use ($origin, $closingWords): void {
            $this->markWritten($origin, $this->textsEqualTo($closingWords, $origin));

            $this->cache->put(self::closingKeyOf($origin), trim($closingWords), self::KEPT_SECONDS_LIMIT);
        });
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function stayingTextsOf(RunOrigin $origin): array
    {
        return $this->waitingIn($origin)->stayingOf($this->textsOf($origin));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function stayingSince(RunOrigin $origin): Option
    {
        return $this->waitingIn($origin)->stayingSince->map(CarbonImmutable::parse(...));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function writtenAtOf(RunOrigin $origin, string $text): Option
    {
        $known = array_filter(
            [...$this->waitingIn($origin)->reported, ...$this->unwrittenIn($origin)],
            static fn (string $other): bool => self::isSameText(trim($other), $text),
        );

        $times = array_intersect_key($this->cache->get(self::timesKeyOf($origin), []), $known);

        if ($times === []) {
            return new None();
        }

        // Words the agent wrote more than once belong to the last time it did.
        return new Some(CarbonImmutable::parse(max($times)));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function writeUnwritten(RunOrigin $origin, Closure $write): void
    {
        $lock = $this->cache->lock(self::piecesKeyOf($origin).':lock', self::STORE_SECONDS_LIMIT);

        $lock->block(self::STORE_SECONDS_LIMIT, function () use ($origin, $write): void {
            $since = $this->waitingIn($origin)->since()->map(CarbonImmutable::parse(...));

            $texts = $this->textsOf($origin);

            foreach ($texts as $text) {
                $writtenAt = $this->writtenAtOf($origin, $text)->orElse($since);
                $key = $this->sendKeyOf($origin, [$text]);

                if (! $write($text, $writtenAt, $key)) {
                    continue;
                }

                // The lines that still come in after a stop belong to the last text.
                if ($text === array_last($texts)) {
                    $this->noteStoppedMessage($origin, [$text], $key, $writtenAt);
                }

                $this->markWritten($origin, [$text]);
            }
        });
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function sendKeyOf(RunOrigin $origin, array $texts): string
    {
        $open = $this->unwrittenIn($origin) + $this->newOf($origin);
        $firstText = array_first($texts);
        $openId = array_find_key($open, static fn (string $text): bool => $text === $firstText);
        $textId = Option::fromValue($openId)->getOrElse($firstText);
        $start = Option::fromArraysValue($this->lengthsInMessagesOf($origin), $textId)->getOrElse(0);

        // The driver may give its texts the same ids again after they were cleared.
        $period = $this->cache->remember(
            self::periodKeyOf($origin),
            self::KEPT_SECONDS_LIMIT,
            static fn (): string => (string) Str::ulid(),
        );

        return hash('sha256', "{$period}:{$textId}:{$start}");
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
            return false;
        }

        try {
            yield from $steps();
        } finally {
            $lock->release();
        }

        return true;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function markWritten(RunOrigin $origin, array $texts): void
    {
        $waiting = $this->waitingIn($origin);
        $new = $this->newOf($origin);
        $awaited = array_intersect($new, $texts);

        $written = array_intersect($this->unwrittenIn($origin), $texts);
        $wholeTexts = array_intersect_key($this->writtenIn($origin), $written);
        $lengths = [...$this->lengthsInMessagesOf($origin), ...array_map(strlen(...), $wholeTexts)];

        $shownIds = array_keys(array_diff_key($waiting->reported, $new));
        $known = array_fill_keys($shownIds, self::AWAITED_NO_LONGER);
        $reported = [...$known, ...$this->toldOf($origin), ...$awaited];

        $this->cache->put(self::lengthsKeyOf($origin), $lengths, self::KEPT_SECONDS_LIMIT);
        $this->cache->put(self::toldKeyOf($origin), $reported, self::KEPT_SECONDS_LIMIT);

        $this->keepWaiting($origin, $waiting->afterWrite($texts));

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
        $start = substr(array_last($texts), 0, $length);
        $written = trim($start);

        if (! str_starts_with($closingWords, $written)) {
            return $closingWords;
        }

        $rest = substr($closingWords, strlen($written));

        return trim($rest);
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
        $this->cache->forget(self::periodKeyOf($origin));
        $this->cache->forget(self::timesKeyOf($origin));

        $this->keepWaiting($origin, $this->waitingIn($origin)->afterTurn());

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
     * The open texts of the run that hold the same words.
     *
     * @param  string  $words
     * @param  RunOrigin  $origin
     * @return list<string>
     */
    private function textsEqualTo(string $words, RunOrigin $origin): array
    {
        $texts = $this->textsOf($origin);
        $equal = array_filter($texts, static fn (string $text): bool => trim($text) === trim($words));

        return array_values($equal);
    }

    /**
     * The reported texts that are new here: not reported before, not what the turn before closed with, and not added
     * already, whole or up to where it is.
     *
     * @param  RunOrigin  $origin
     * @return array<string, string>
     */
    private function newOf(RunOrigin $origin): array
    {
        $reported = $this->waitingIn($origin)->reported;

        $stoppedTexts = $this->stoppedTextOf($origin)
            ->map(static fn (StoppedTextData $stopped): string => $stopped->lastText());

        $addedTexts = array_map(trim(...), [...$this->writtenIn($origin), ...$stoppedTexts]);
        $added = array_filter($addedTexts, self::isWritten(...));
        $unknown = array_diff_key($reported, $this->toldOf($origin));
        $texts = array_filter(array_map(trim(...), $unknown), self::isWritten(...));
        $closingWords = $this->cache->get(self::closingKeyOf($origin), '');
        $open = array_diff($texts, [$closingWords]);

        $addedAlready = array_filter($open, self::startsWithAny(?, $added));

        return array_diff_key($open, $addedAlready);
    }

    /**
     * Whether both are the same text, of which one may be only the start.
     */
    private static function isSameText(string $first, string $second): bool
    {
        return self::isWritten($first) && (str_starts_with($first, $second) || str_starts_with($second, $first));
    }

    /**
     * Whether the text starts with one of the others.
     *
     * @param  string  $text
     * @param  array<array-key, string>  $starts
     * @return bool
     */
    private static function startsWithAny(string $text, array $starts): bool
    {
        return array_any($starts, str_starts_with($text, ?));
    }

    /**
     * What each text of the run holds after the part that stands in a message, by its id; empty for one that stands in a
     * message whole.
     *
     * @param  RunOrigin  $origin
     * @return array<string, string>
     */
    private function unwrittenIn(RunOrigin $origin): array
    {
        $lengths = $this->lengthsInMessagesOf($origin);
        $unwritten = [];

        foreach ($this->writtenIn($origin) as $textId => $text) {
            $rest = substr($text, $lengths[$textId] ?? 0);

            $unwritten[$textId] = trim($rest);
        }

        return $unwritten;
    }

    /**
     * What is left of each text whose start stands in a message already, as someone else wrote while the agent did: no
     * reply takes the place of half a text.
     *
     * @param  RunOrigin  $origin
     * @return list<string>
     */
    private function restsIn(RunOrigin $origin): array
    {
        $started = array_filter($this->lengthsInMessagesOf($origin));
        $rests = array_intersect_key($this->unwrittenIn($origin), $started);

        return array_values(array_filter($rests, self::isWritten(...)));
    }

    /**
     * Sorts a text that came in after the tool that followed it: it counts as written when that was a reply, and stays to be
     * written when it was other work.
     */
    private function sortLate(RunOrigin $origin, string $textId, string $text, CarbonImmutable $writtenAt): void
    {
        $waiting = $this->waitingIn($origin);
        $time = self::timeOf($writtenAt);

        if ($waiting->isRepliedAfter($time)) {
            $this->keepLength($origin, $textId, $text);
        } elseif ($waiting->isWorkedAfter($time)) {
            $this->keepWaiting($origin, $waiting->withStaying([trim($text)], new Some($time)));
        }
    }

    /**
     * Goes through the change while no one else writes the texts of the run and no new piece comes in; skips it when that
     * takes too long, so no tool waits for it.
     *
     * @param  RunOrigin  $origin
     * @param  Closure(): void  $change
     */
    private function whileFree(RunOrigin $origin, Closure $change): void
    {
        foreach ($this->whileLocked($origin, static fn (): array => [$change]) as $step) {
            $step();
        }
    }

    /**
     * Keeps that the whole text stands in a message.
     */
    private function keepLength(RunOrigin $origin, string $textId, string $text): void
    {
        $lengths = [
            ...$this->lengthsInMessagesOf($origin),
            $textId => strlen($text),
        ];

        $this->cache->put(self::lengthsKeyOf($origin), $lengths, self::KEPT_SECONDS_LIMIT);
    }

    /**
     * The time in the one form that sorts as text, in UTC.
     */
    private static function timeOf(CarbonInterface $time): string
    {
        return $time->toImmutable()->utc()->format(self::TIME_FORMAT);
    }

    /**
     * What each text holds after the part that stands in a message, without an empty one and one that holds an access key;
     * those the driver only reported come last.
     *
     * @param  RunOrigin  $origin
     * @return list<string>
     */
    private function filledTextsOf(RunOrigin $origin): array
    {
        $allowed = array_filter($this->writtenIn($origin), MessageKeyFilter::allows(...));
        $unwritten = array_intersect_key($this->unwrittenIn($origin), $allowed);
        $reported = array_filter($this->newOf($origin), MessageKeyFilter::allows(...));
        $texts = array_merge(array_values($unwritten), array_values($reported));

        return array_values(array_filter($texts, self::isWritten(...)));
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

        $this->keepLength($origin, $textId, $text);

        if ($told[$id] === trim($text)) {
            $told[$id] = self::AWAITED_NO_LONGER;

            $this->cache->put(self::toldKeyOf($origin), $told, self::KEPT_SECONDS_LIMIT);
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function withdraw(RunOrigin $origin): void
    {
        foreach ($this->receivers() as $receiver) {
            $receiver->withdraw($origin);
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function awaitLastLines(RunOrigin $origin, CarbonImmutable $stoppedAt): void
    {
        $this->whileFree($origin, function () use ($origin, $stoppedAt): void {
            $this->settleStoppedText($origin, isWritten: false);

            $this->keepStoppedText($origin, StoppedTextData::from(['stoppedAt' => $stoppedAt->toISOString()]));
        });
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function noteStoppedMessage(
        RunOrigin $origin,
        array $texts,
        string $key,
        Option $writtenAt = new None(),
    ): void {
        $last = array_last($texts);
        $textId = array_find_key($this->unwrittenIn($origin), static fn (string $text): bool => $text === $last);

        if ($textId === null) {
            return;
        }

        $textsBefore = array_slice($texts, 0, -1);
        $start = $this->lengthsInMessagesOf($origin)[$textId] ?? 0;
        $pieces = $this->cache->get(self::piecesKeyOf($origin), [])[$textId];

        $time = $writtenAt->map(self::timeOf(...));

        $awaiting = $this->stoppedTextOf($origin)
            ->filter(static fn (StoppedTextData $stopped): bool => $stopped->key->isEmpty());

        foreach ($awaiting as $stopped) {
            $written = $stopped->inMessage($key, (string) $textId, $textsBefore, $start, $pieces, $time);

            $this->keepStoppedText($origin, $written);
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function stoppedTextOf(RunOrigin $origin): Option
    {
        return Option::fromValue($this->cache->get(self::stoppedKeyOf($origin)))->map(StoppedTextData::from(...));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function settleStoppedText(RunOrigin $origin, bool $isWritten): void
    {
        $open = $this->stoppedTextOf($origin)
            ->filterNot(static fn (StoppedTextData $stopped): bool => $stopped->isSettled);

        foreach ($open as $stopped) {
            if ($isWritten) {
                $stopped = $stopped->writtenWhole();
            }

            $this->keepStoppedText($origin, $stopped->settled());

            foreach ($stopped->textId as $textId) {
                if ($this->isGivenBack($origin, $textId, $stopped)) {
                    $this->giveBack($origin, $textId, $stopped);
                }
            }
        }
    }

    /**
     * Whether the run holds the text again: where it still holds its start, or where a line stands in no message and no
     * later text has its id.
     */
    private function isGivenBack(RunOrigin $origin, string $textId, StoppedTextData $stopped): bool
    {
        foreach (Option::fromArraysValue($this->writtenIn($origin), $textId) as $text) {
            return str_starts_with($stopped->lastText(), $text);
        }

        return ! $stopped->isWhole();
    }

    /**
     * Has the run hold the text with every line that came in.
     */
    private function giveBack(RunOrigin $origin, string $textId, StoppedTextData $stopped): void
    {
        $pieces = $this->cache->get(self::piecesKeyOf($origin), []);
        $texts = $this->writtenIn($origin);

        $pieces[$textId] = $stopped->pieces;

        $texts[$textId] = $stopped->lastText();

        $this->cache->put(self::piecesKeyOf($origin), $pieces, self::KEPT_SECONDS_LIMIT);
        $this->cache->put(self::keyOf($origin), $texts, self::KEPT_SECONDS_LIMIT);

        $this->keepLength($origin, $textId, substr($stopped->lastText(), 0, $stopped->writtenLength));
    }

    /**
     * Keeps the text of the stopped turn.
     */
    private function keepStoppedText(RunOrigin $origin, StoppedTextData $stopped): void
    {
        $this->cache->put(self::stoppedKeyOf($origin), $stopped->toArray(), self::KEPT_SECONDS_LIMIT);
    }

    /**
     * The cache key of the text of the stopped turn, which stays when the texts of the run are cleared.
     */
    private static function stoppedKeyOf(RunOrigin $origin): string
    {
        return "run-texts-stopped:{$origin->runId}";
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
     * Which texts of the run stay and which wait.
     */
    private function waitingIn(RunOrigin $origin): WaitingTextsData
    {
        return WaitingTextsData::from($this->cache->get(self::waitingKeyOf($origin), []));
    }

    /**
     * Keeps which texts of the run stay and which wait.
     */
    private function keepWaiting(RunOrigin $origin, WaitingTextsData $waiting): void
    {
        $this->cache->put(self::waitingKeyOf($origin), $waiting->toArray(), self::KEPT_SECONDS_LIMIT);
    }

    /**
     * The cache key of which texts of the run stay and which wait.
     */
    private static function waitingKeyOf(RunOrigin $origin): string
    {
        return "run-texts-waiting:{$origin->runId}";
    }

    /**
     * The cache key of the name of the time since the texts were cleared last.
     */
    private static function periodKeyOf(RunOrigin $origin): string
    {
        return "run-texts-period:{$origin->runId}";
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
            foreach ($this->stoppedTextOf($origin) as $stopped) {
                if ($stopped->takes($piece)) {
                    $this->keepStoppedText($origin, $stopped->withPiece($piece));

                    return false;
                }
            }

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

            foreach ($piece->writtenMoment() as $moment) {
                $this->sortLate($origin, $piece->textId, $texts[$piece->textId], $moment);
            }

            return true;
        });
    }

    /**
     * When the first text that stands in no message yet was written: never after the newest one that was reported, nor
     * after the stop of its turn. None when nothing says so.
     *
     * @param  RunOrigin  $origin
     * @param  Option<CarbonInterface>  $reportedAt
     * @return Option<string>
     */
    private function earliestTimeOf(RunOrigin $origin, Option $reportedAt): Option
    {
        $known = array_map(self::timeOf(...), [...$this->firstWrittenAtOf($origin), ...$reportedAt]);
        $times = [...$known, ...$this->waitingIn($origin)->stoppedAt];

        sort($times);

        return Option::fromValue(array_first($times));
    }

    /**
     * Keeps when the driver wrote the text, by the first piece that says so.
     */
    private function keepWrittenAt(RunOrigin $origin, string $textId, CarbonInterface $moment): void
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
        $times = $this->cache->get(self::timesKeyOf($origin), []);
        $unwritten = array_filter($this->unwrittenIn($origin), self::isWritten(...));
        $known = array_intersect_key($times, $unwritten);

        if ($known === []) {
            return new None();
        }

        $first = min($known);

        return new Some(CarbonImmutable::parse($first));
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
