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
use Illuminate\Support\Str;
use Override;

/**
 * Keeps the texts an agent in a terminal wrote since its last message, and passes each piece on to the receivers.
 */
final readonly class RunTextLog implements Contracts\RunTextLog
{
    /**
     * What is known of the texts of a run, each part by its name: the pieces and the texts they make, how much of each
     * stands in a message, what the driver told of them, when each was written, and what the last turn closed with.
     */
    private const string PIECES = 'pieces';

    private const string TEXTS = 'texts';

    private const string LENGTHS = 'lengths';

    private const string TOLD = 'told';

    private const string TIMES = 'times';

    private const string CLOSING = 'closing';

    /**
     * Which texts stay and which wait, the text of a stopped turn, and the name of the time since they were cleared.
     */
    private const string WAITING = 'waiting';

    private const string STOPPED = 'stopped';

    private const string PERIOD = 'period';

    /**
     * The form of a time that is compared as text.
     */
    private const string TIME_FORMAT = 'Y-m-d\TH:i:s.v\Z';

    /**
     * What stands for a reported text that was added whole since: a character no text of a driver holds.
     */
    private const string AWAITED_NO_LONGER = "\0";

    public function __construct(private RunTextParts $kept, private Journal $journal) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function add(RunOrigin $origin, RunTextPieceData $piece): void
    {
        if (! $this->store($origin, $piece)) {
            return;
        }

        $number = $this->kept->look($origin, fn (): Option => $this->shownNumberOf($origin, $piece->textId));

        foreach ($number as $place) {
            foreach (Option::fromValue($piece->words) as $words) {
                $next = new TurnTextPiece(DriverTextType::Reply, $place, $piece->index + 1, $words);

                foreach ($this->receivers() as $receiver) {
                    $receiver->receive($origin, $next);
                }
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
        return $this->kept->look($origin, function () use ($origin): array {
            // The driver may show the words a turn closed with only after the turn ended.
            $open = array_diff($this->filledTextsOf($origin), [...$this->closingWordsOf($origin)]);

            return array_values($open);
        });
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
        $this->kept->change($origin, function () use ($origin, $reported, $isWork, $reportedAt, $calledAt): void {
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
        $this->kept->change($origin, function () use ($origin, $stoppedAt): void {
            $this->keepWaiting($origin, $this->waitingIn($origin)->withStop(self::timeOf($stoppedAt)));
        });
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function noteReply(RunOrigin $origin, array $reported, Option $calledAt = new None()): void
    {
        $this->kept->change($origin, function () use ($origin, $reported, $calledAt): void {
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
        $this->kept->change($origin, function () use ($origin, $reported, $calledAt): void {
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
        $this->kept->change($origin, function () use ($origin, $closingWords): void {
            $this->markWritten($origin, $this->textsEqualTo($closingWords, $origin));

            $this->kept->put($origin, self::CLOSING, trim($closingWords));
        });
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function stayingTextsOf(RunOrigin $origin): array
    {
        return $this->kept->look($origin, function () use ($origin): array {
            return $this->waitingIn($origin)->stayingOf($this->textsOf($origin));
        });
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
        return $this->kept->look($origin, function () use ($origin, $text): Option {
            $known = array_filter(
                [...$this->waitingIn($origin)->reported, ...$this->unwrittenIn($origin)],
                static fn (string $other): bool => self::isSameText(trim($other), $text),
            );

            $times = array_intersect_key($this->kept->part($origin, self::TIMES, []), $known);

            if ($times === []) {
                return new None();
            }

            // Words the agent wrote more than once belong to the last time it did.
            return new Some(CarbonImmutable::parse(max($times)));
        });
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function writeUnwritten(RunOrigin $origin, Closure $write): void
    {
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
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function sendKeyOf(RunOrigin $origin, array $texts): string
    {
        // The driver may give its texts the same ids again after they were cleared.
        $period = $this->periodOf($origin);

        return $this->kept->look($origin, function () use ($origin, $texts, $period): string {
            $open = $this->unwrittenIn($origin) + $this->newOf($origin);
            $firstText = array_first($texts);
            $openId = array_find_key($open, static fn (string $text): bool => $text === $firstText);
            $textId = Option::fromValue($openId)->getOrElse($firstText);
            $start = $this->lengthInMessageOf($origin, $textId);

            return hash('sha256', "{$period}:{$textId}:{$start}");
        });
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function markWritten(RunOrigin $origin, array $texts): void
    {
        $this->kept->change($origin, function () use ($origin, $texts): void {
            $waiting = $this->waitingIn($origin);
            $new = $this->newOf($origin);
            $awaited = array_intersect($new, $texts);

            $written = array_intersect($this->unwrittenIn($origin), $texts);
            $wholeTexts = array_intersect_key($this->writtenIn($origin), $written);
            $lengths = [...$this->lengthsInMessagesOf($origin), ...array_map(strlen(...), $wholeTexts)];

            $shownIds = array_keys(array_diff_key($waiting->reported, $new));
            $known = array_fill_keys($shownIds, self::AWAITED_NO_LONGER);
            $reported = [...$known, ...$this->toldOf($origin), ...$awaited];

            $this->kept->put($origin, self::LENGTHS, $lengths);
            $this->kept->put($origin, self::TOLD, $reported);

            $this->keepWaiting($origin, $waiting->afterWrite($texts));
        });

        $this->forgetShown($origin);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function lengthsInMessagesOf(RunOrigin $origin): array
    {
        return $this->kept->part($origin, self::LENGTHS, []);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function unwrittenPartOf(RunOrigin $origin, string $closingWords): string
    {
        return $this->kept->look($origin, function () use ($origin, $closingWords): string {
            $texts = $this->writtenIn($origin);

            if ($texts === []) {
                return $closingWords;
            }

            $length = $this->lengthInMessageOf($origin, array_key_last($texts));
            $start = substr(array_last($texts), 0, $length);
            $written = trim($start);

            if (! str_starts_with($closingWords, $written)) {
                return $closingWords;
            }

            $rest = substr($closingWords, strlen($written));

            return trim($rest);
        });
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function clear(RunOrigin $origin): void
    {
        $this->kept->change($origin, function () use ($origin): void {
            $this->kept->forget(
                $origin,
                self::TEXTS,
                self::PIECES,
                self::LENGTHS,
                self::TOLD,
                self::PERIOD,
                self::TIMES,
            );

            $this->keepWaiting($origin, $this->waitingIn($origin)->afterTurn());
        });

        $this->forgetShown($origin);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function close(RunOrigin $origin, string $closingWords): void
    {
        $this->clear($origin);

        $this->kept->put($origin, self::CLOSING, trim($closingWords));
    }

    /**
     * The place of the text among those of the run, from 1; none for one that is not shown, as it stands in a message
     * whole or holds an access key.
     *
     * @param  RunOrigin  $origin
     * @param  string  $textId
     * @return Option<int>
     */
    private function shownNumberOf(RunOrigin $origin, string $textId): Option
    {
        $texts = $this->writtenIn($origin);
        $length = $this->lengthInMessageOf($origin, $textId);

        return Option::fromArraysValue($texts, $textId)
            ->filter(static fn (string $text): bool => $length !== strlen($text) && MessageKeyFilter::allows($text))
            ->map(static fn (): int => (int) array_search($textId, array_keys($texts), true) + 1);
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
        $open = array_diff($texts, [...$this->closingWordsOf($origin)]);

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
        $unwritten = [];

        foreach ($this->writtenIn($origin) as $textId => $text) {
            $rest = substr($text, $this->lengthInMessageOf($origin, $textId));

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
     * Keeps that the whole text stands in a message.
     */
    private function keepLength(RunOrigin $origin, string $textId, string $text): void
    {
        $lengths = [
            ...$this->lengthsInMessagesOf($origin),
            $textId => strlen($text),
        ];

        $this->kept->put($origin, self::LENGTHS, $lengths);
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
            static fn (string $whole): bool => str_starts_with($whole, trim($text)),
        );

        if ($id === null) {
            return;
        }

        $this->keepLength($origin, $textId, $text);

        if ($told[$id] === trim($text)) {
            $told[$id] = self::AWAITED_NO_LONGER;

            $this->kept->put($origin, self::TOLD, $told);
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
        $this->kept->change($origin, function () use ($origin, $stoppedAt): void {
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
        $this->kept->change($origin, function () use ($origin, $texts, $key, $writtenAt): void {
            $last = array_last($texts);
            $textId = array_find_key($this->unwrittenIn($origin), static fn (string $text): bool => $text === $last);

            if ($textId === null) {
                return;
            }

            $textsBefore = array_slice($texts, 0, -1);
            $start = $this->lengthInMessageOf($origin, $textId);
            $pieces = $this->kept->part($origin, self::PIECES, [])[$textId];

            $time = $writtenAt->map(self::timeOf(...));

            $awaiting = $this->stoppedTextOf($origin)
                ->filter(static fn (StoppedTextData $stopped): bool => $stopped->key->isEmpty());

            foreach ($awaiting as $stopped) {
                $written = $stopped->inMessage($key, (string) $textId, $textsBefore, $start, $pieces, $time);

                $this->keepStoppedText($origin, $written);
            }
        });
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function stoppedTextOf(RunOrigin $origin): Option
    {
        return Option::fromValue($this->kept->part($origin, self::STOPPED, null))->map(StoppedTextData::from(...));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function settleStoppedText(RunOrigin $origin, bool $isWritten): void
    {
        $this->kept->change($origin, function () use ($origin, $isWritten): void {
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
        });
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
        $pieces = $this->kept->part($origin, self::PIECES, []);
        $texts = $this->writtenIn($origin);

        $pieces[$textId] = $stopped->pieces;

        $texts[$textId] = $stopped->lastText();

        $this->kept->put($origin, self::PIECES, $pieces);
        $this->kept->put($origin, self::TEXTS, $texts);

        $this->keepLength($origin, $textId, substr($stopped->lastText(), 0, $stopped->writtenLength));
    }

    /**
     * Keeps the text of the stopped turn.
     */
    private function keepStoppedText(RunOrigin $origin, StoppedTextData $stopped): void
    {
        $this->kept->put($origin, self::STOPPED, $stopped->toArray());
    }

    /**
     * The name of the time since the texts of the run were cleared, made when it is first asked for.
     */
    private function periodOf(RunOrigin $origin): string
    {
        if ($this->kept->part($origin, self::PERIOD, null) === null) {
            $this->kept->put($origin, self::PERIOD, (string) Str::ulid());
        }

        return $this->kept->part($origin, self::PERIOD, $origin->runId);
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
        return $this->kept->part($origin, self::TEXTS, []);
    }

    /**
     * The words the last turn closed with; none before one did.
     *
     * @param  RunOrigin  $origin
     * @return Option<string>
     */
    private function closingWordsOf(RunOrigin $origin): Option
    {
        return Option::fromValue($this->kept->part($origin, self::CLOSING, []));
    }

    /**
     * How much of the text stands in a message; 0 for one that stands in none.
     */
    private function lengthInMessageOf(RunOrigin $origin, string $textId): int
    {
        return Option::fromArraysValue($this->lengthsInMessagesOf($origin), $textId)->getOrElse(0);
    }

    /**
     * The texts the driver reported, by its id of each, with a mark for one that is awaited no longer.
     *
     * @param  RunOrigin  $origin
     * @return array<string, string>
     */
    private function toldOf(RunOrigin $origin): array
    {
        return $this->kept->part($origin, self::TOLD, []);
    }

    /**
     * Which texts of the run stay and which wait.
     */
    private function waitingIn(RunOrigin $origin): WaitingTextsData
    {
        return WaitingTextsData::from($this->kept->part($origin, self::WAITING, []));
    }

    /**
     * Keeps which texts of the run stay and which wait.
     */
    private function keepWaiting(RunOrigin $origin, WaitingTextsData $waiting): void
    {
        $this->kept->put($origin, self::WAITING, $waiting->toArray());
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
        $isNew = false;

        $this->kept->change($origin, function () use ($origin, $piece, &$isNew): void {
            $isNew = $this->storeInPlace($origin, $piece);
        });

        return $isNew;
    }

    /**
     * Keeps the piece among what is known of the run, and says whether it is a new one.
     */
    private function storeInPlace(RunOrigin $origin, RunTextPieceData $piece): bool
    {
        foreach ($this->stoppedTextOf($origin) as $stopped) {
            if ($stopped->takes($piece)) {
                $this->keepStoppedText($origin, $stopped->withPiece($piece));

                return false;
            }
        }

        $pieces = $this->kept->part($origin, self::PIECES, []);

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

        $this->kept->put($origin, self::PIECES, $pieces);
        $this->kept->put($origin, self::TEXTS, $texts);

        $this->noteTold($origin, $piece->textId, $texts[$piece->textId]);

        foreach ($piece->writtenMoment() as $moment) {
            $this->sortLate($origin, $piece->textId, $texts[$piece->textId], $moment);
        }

        return true;
    }

    /**
     * When the first text that stands in no message yet was written: never after the newest one that was reported, nor
     * after the stop of its turn. None when nothing says so.
     *
     * @param  RunOrigin  $origin
     * @param  Option<CarbonInterface>  $reportedAt
     * @return Option<string>
     */
    private function earliestTimeOf(RunOrigin $origin, Option $reportedAt = new None()): Option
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
        $times = $this->kept->part($origin, self::TIMES, []);

        $times[$textId] ??= $moment->toIso8601String();

        $this->kept->put($origin, self::TIMES, $times);
    }

    /**
     * When the driver wrote the first of the texts that stand in no message yet; none when it did not say.
     *
     * @param  RunOrigin  $origin
     * @return Option<CarbonImmutable>
     */
    private function firstWrittenAtOf(RunOrigin $origin): Option
    {
        $times = $this->kept->part($origin, self::TIMES, []);
        $unwritten = array_filter($this->unwrittenIn($origin), self::isWritten(...));
        $known = array_intersect_key($times, $unwritten);

        if ($known === []) {
            return new None();
        }

        $first = min($known);

        return new Some(CarbonImmutable::parse($first));
    }

    /**
     * Whether a text holds anything; a text such as "0" does.
     */
    private static function isWritten(string $text): bool
    {
        return Option::fromValue($text)->isDefined();
    }
}
