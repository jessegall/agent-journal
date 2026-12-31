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
use App\Engine\Sessions\Dto\TurnReply;
use App\Engine\Sessions\Dto\TurnTextPiece;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Str;
use Override;

/**
 * Keeps the texts an agent in a terminal wrote since its last message, and passes each piece on to the receivers.
 */
#[Scoped]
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
    private const string TIME_FORMAT = 'Y-m-d\TH:i:s.u\Z';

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
                $startedAt = $this->startOf($origin, $piece->textId);
                $next = new TurnTextPiece(DriverTextType::Reply, $place, $piece->index + 1, $words, $startedAt);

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
            // A text that was shown stands where it began, whatever the driver reports of it later.
            foreach ([$this->unwrittenIn($origin), $this->waitingIn($origin)->reported] as $texts) {
                $times = array_intersect_key($this->timesIn($origin), self::textsNamedBy($text, $texts));

                // Words the agent wrote more than once belong to the last time it did.
                if ($times !== []) {
                    return new Some(CarbonImmutable::parse(max($times)));
                }
            }

            return new None();
        });
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function sendKeyOf(RunOrigin $origin, string $text): string
    {
        // The driver may give its texts the same ids again after they were cleared.
        $period = $this->periodOf($origin);

        return $this->kept->look($origin, $this->keyInPeriod($origin, $text, $period, ...));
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
     * Those of the texts the words belong to: each that starts with them, and the last one also when it is the start of
     * the words, as only that one may still grow.
     *
     * @param  string  $words
     * @param  array<string, string>  $texts
     * @return array<string, string>
     */
    private static function textsNamedBy(string $words, array $texts): array
    {
        $trimmed = array_map(trim(...), $texts);
        $written = array_filter($trimmed, self::isWritten(...));
        $named = array_filter($written, str_starts_with(?, $words));
        $last = array_slice($written, -1, preserve_keys: true);

        return $named + array_filter($last, str_starts_with($words, ?));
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
     * What each text holds after the part that stands in a message, without an empty one, one that holds an access key
     * and one that only says there is nothing to add; those the driver only reported come last.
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
        $written = array_filter($texts, self::isWritten(...));

        return array_values(array_filter($written, self::hasNews(...)));
    }

    /**
     * Whether the text says more than that the agent has nothing to add.
     */
    private static function hasNews(string $text): bool
    {
        return ! TurnReply::saysNothingNew($text);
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
        string $text,
        string $key,
        Option $writtenAt = new None(),
    ): void {
        $this->kept->change($origin, $this->placeStoppedText($origin, $text, $key, $writtenAt, ...));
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
        $this->kept->change($origin, $this->settleOpenText($origin, $isWritten, ...));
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
     * Has those who show what the run writes let go of what a message holds.
     */
    private function forgetShown(RunOrigin $origin): void
    {
        $openSince = $this->kept->look($origin, fn (): Option => $this->firstWrittenAtOf($origin));

        foreach ($this->receivers() as $receiver) {
            $receiver->forget($origin, $openSince);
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

        $this->keepWrittenAt($origin, $piece->textId, $this->beginningOf($origin, $piece));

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
     * When the text of the piece began, as far as the journal knows at its first piece: when the driver wrote it, as it
     * says with the piece or with a tool that came in before it, and else now. Never after the stop of its turn.
     */
    private function beginningOf(RunOrigin $origin, RunTextPieceData $piece): CarbonImmutable
    {
        $beganAt = $piece->writtenMoment()
            ->orElse($this->reportedAtOf($origin, trim($piece->words)))
            ->getOrCall(CarbonImmutable::now(...));

        return $this->waitingIn($origin)->stoppedAt
            ->map(CarbonImmutable::parse(...))
            ->filter($beganAt->greaterThan(...))
            ->getOrElse($beganAt);
    }

    /**
     * When the driver wrote the text that opens with these words, as it reported with a tool before it showed them; none
     * when it did not.
     *
     * @param  RunOrigin  $origin
     * @param  string  $words
     * @return Option<CarbonImmutable>
     */
    private function reportedAtOf(RunOrigin $origin, string $words): Option
    {
        if (! self::isWritten($words)) {
            return new None();
        }

        $reported = array_filter($this->newOf($origin), str_starts_with(?, $words));
        $times = array_intersect_key($this->timesIn($origin), $reported);

        return Option::fromValue(array_first($times))->map(CarbonImmutable::parse(...));
    }

    /**
     * When the text the run is writing began.
     */
    private function startOf(RunOrigin $origin, string $textId): CarbonImmutable
    {
        return CarbonImmutable::parse($this->timesIn($origin)[$textId]);
    }

    /**
     * When each text of the run began, by its id.
     *
     * @param  RunOrigin  $origin
     * @return array<string, string>
     */
    private function timesIn(RunOrigin $origin): array
    {
        return $this->kept->part($origin, self::TIMES, []);
    }

    /**
     * Keeps when the text began. What was kept of it first stays, so a text that grows never moves.
     */
    private function keepWrittenAt(RunOrigin $origin, string $textId, CarbonInterface $moment): void
    {
        $times = $this->timesIn($origin);

        $times[$textId] ??= self::timeOf($moment);

        $this->kept->put($origin, self::TIMES, $times);
    }

    /**
     * When the first of the texts that stand in no message yet began; none when there is none.
     *
     * @param  RunOrigin  $origin
     * @return Option<CarbonImmutable>
     */
    private function firstWrittenAtOf(RunOrigin $origin): Option
    {
        $unwritten = array_filter($this->unwrittenIn($origin), self::isWritten(...));
        $known = array_intersect_key($this->timesIn($origin), $unwritten);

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

    /**
     * The key the text is sent by in the period.
     */
    private function keyInPeriod(RunOrigin $origin, string $text, string $period): string
    {
        $open = $this->unwrittenIn($origin) + $this->newOf($origin);
        $openId = array_find_key($open, self::isSameText(?, $text));
        $textId = Option::fromValue($openId)->getOrElse($text);
        $start = $this->lengthInMessageOf($origin, $textId);

        return hash('sha256', "{$period}:{$textId}:{$start}");
    }

    /**
     * Whether the two texts are the same.
     */
    private static function isSameText(string $other, string $text): bool
    {
        return $other === $text;
    }

    /**
     * Notes where the stopped text stands in the message, for those that wait for it.
     *
     * @param  RunOrigin  $origin
     * @param  string  $text
     * @param  string  $key
     * @param  Option<CarbonImmutable>  $writtenAt
     */
    private function placeStoppedText(
        RunOrigin $origin,
        string $text,
        string $key,
        Option $writtenAt = new None(),
    ): void {
        $textId = array_find_key($this->unwrittenIn($origin), self::isSameText(?, $text));

        if ($textId === null) {
            return;
        }

        $start = $this->lengthInMessageOf($origin, $textId);
        $pieces = $this->kept->part($origin, self::PIECES, [])[$textId];

        $time = $writtenAt->map(self::timeOf(...));

        $awaiting = $this->stoppedTextOf($origin)->filter(self::awaitsKey(...));

        foreach ($awaiting as $stopped) {
            $written = $stopped->inMessage($key, (string) $textId, $start, $pieces, $time);

            $this->keepStoppedText($origin, $written);
        }
    }

    /**
     * Whether the stopped text has no key yet.
     */
    private static function awaitsKey(StoppedTextData $stopped): bool
    {
        return $stopped->key->isEmpty();
    }

    /**
     * Settles the stopped text that is still open, and gives the run its text again where it holds it.
     */
    private function settleOpenText(RunOrigin $origin, bool $isWritten): void
    {
        $open = $this->stoppedTextOf($origin)->filterNot(self::isSettled(...));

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
     * Whether the stopped text was settled.
     */
    private static function isSettled(StoppedTextData $stopped): bool
    {
        return $stopped->isSettled;
    }
}
