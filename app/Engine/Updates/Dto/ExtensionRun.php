<?php

declare(strict_types=1);

namespace App\Engine\Updates\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Updates\Enums\ExtensionChange;
use App\Engine\Updates\Enums\ExtensionFailure;
use App\Engine\Updates\Enums\ExtensionStep;
use App\Engine\Updates\Enums\UpdateResult;
use Carbon\CarbonImmutable;

/**
 * What the host updater wrote about its last run for an extension.
 */
final class ExtensionRun extends JournalDto
{
    /**
     * @param  ExtensionChange  $change
     * @param  string  $id  the version or extension of the request, in small letters
     * @param  Option<string>  $subject  the key of the extension, from when its files are handed over
     * @param  Option<UpdateResult>  $result
     * @param  Option<ExtensionStep>  $step  the step it is in, or failed in
     * @param  Option<ExtensionFailure>  $failure
     * @param  Option<string>  $detail  plain text from outside
     * @param  bool  $isBack  the script saw that all is back
     * @param  bool  $hasRun  the extension's code ran in the real journal
     * @param  Option<CarbonImmutable>  $started
     * @param  Option<CarbonImmutable>  $finished
     * @param  array<string, int>  $times  when each part reached started, by its step or "back", in seconds since 1970
     */
    public function __construct(
        public readonly ExtensionChange $change,
        public readonly string $id,
        public readonly Option $subject = new None(),
        public readonly Option $result = new None(),
        public readonly Option $step = new None(),
        public readonly Option $failure = new None(),
        public readonly Option $detail = new None(),
        public readonly bool $isBack = false,
        public readonly bool $hasRun = false,
        public readonly Option $started = new None(),
        public readonly Option $finished = new None(),
        public readonly array $times = [],
    ) {}

    /**
     * The run of the values of the status file; none for a run that is no run for an extension.
     *
     * @param  array<string, string>  $values
     * @return Option<self>
     */
    public static function ofValues(array $values): Option
    {
        $change = self::textOf($values, 'change')->flatMap(static fn (string $text): Option => Option::fromValue(
            ExtensionChange::tryFrom($text),
        ));

        if ($change->isEmpty() || ! isset($values['id'])) {
            return new None();
        }

        return new Some(new self(
            $change->get(),
            $values['id'],
            self::textOf($values, 'subject'),
            self::textOf($values, 'result')->flatMap(static fn (string $text): Option => Option::fromValue(
                UpdateResult::tryFrom($text),
            )),
            self::textOf($values, 'step')->flatMap(static fn (string $text): Option => Option::fromValue(
                ExtensionStep::tryFrom($text),
            )),
            self::textOf($values, 'reason')->flatMap(static fn (string $text): Option => Option::fromValue(
                ExtensionFailure::tryFrom($text),
            )),
            self::textOf($values, 'detail'),
            self::textOf($values, 'back')->select('yes')->isDefined(),
            self::textOf($values, 'ran')->select('yes')->isDefined(),
            self::textOf($values, 'started')->flatMap(self::timeOf(...)),
            self::textOf($values, 'finished')->flatMap(self::timeOf(...)),
            self::textOf($values, 'times')->map(self::timesOf(...))->getOrElse([]),
        ));
    }

    /**
     * Whether the run failed.
     */
    public function hasFailed(): bool
    {
        return $this->result->select(UpdateResult::Failed)->isDefined();
    }

    /**
     * Whether it failed and left something that was not put back.
     */
    public function failedWithoutAllBack(): bool
    {
        return $this->hasFailed() && ! $this->wasStoppedWithAllBack();
    }

    /**
     * Whether the user stopped it and the script saw that all is back.
     */
    public function wasStoppedWithAllBack(): bool
    {
        return $this->isBack && $this->failure->select(ExtensionFailure::Stopped)->isDefined();
    }

    /**
     * How many seconds the part lasted: until the next one started, or else until the run finished; none for one that
     * was not reached or still runs.
     *
     * @param  string  $part
     * @return Option<int>
     */
    public function secondsOf(string $part): Option
    {
        if (! isset($this->times[$part])) {
            return new None();
        }

        $start = $this->times[$part];
        $later = array_filter($this->times, static fn (int $at): bool => $at > $start);

        return $this->endOfRun($later)->map(static fn (int $at): int => max(0, $at - $start));
    }

    /**
     * The starts of a text such as fetch:100,build:104.
     *
     * @param  string  $text
     * @return array<string, int>
     */
    private static function timesOf(string $text): array
    {
        $times = [];

        foreach (explode(',', $text) as $pair) {
            $words = explode(':', $pair, 2);

            if (count($words) === 2 && ctype_digit($words[1])) {
                $times[$words[0]] = (int) $words[1];
            }
        }

        return $times;
    }

    /**
     * The value under the name without broken characters, such as a letter cut in half; none for a missing or empty one.
     *
     * @param  array<string, string>  $values
     * @param  string  $name
     * @return Option<string>
     */
    private static function textOf(array $values, string $name): Option
    {
        return Option::fromArraysValue($values, $name)->map(self::whole(...))->filter(filled(...));
    }

    /**
     * The text with every byte that is no whole character left out.
     */
    private static function whole(string $text): string
    {
        $flags = ENT_NOQUOTES | ENT_IGNORE;

        return htmlspecialchars_decode(htmlspecialchars($text, $flags, 'UTF-8'), ENT_NOQUOTES);
    }

    /**
     * The time of a count of seconds since 1970; none when the text is no count.
     *
     * @param  string  $seconds
     * @return Option<CarbonImmutable>
     */
    private static function timeOf(string $seconds): Option
    {
        if (! ctype_digit($seconds)) {
            return new None();
        }

        return new Some(CarbonImmutable::createFromTimestamp((int) $seconds));
    }

    /**
     * When the run ended, when it did.
     *
     * @param  array<array-key, int>  $later
     * @return Option<int>
     */
    private function endOfRun(array $later): Option
    {
        if ($later === []) {
            return $this->finished->map(static fn (CarbonImmutable $at): int => $at->getTimestamp());
        }

        return new Some(min($later));
    }

    /**
     * Whether the run has started the step.
     */
    public function hasReached(string $step): bool
    {
        return isset($this->times[$step]);
    }
}
