<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Data\ProcessMemoryData;
use App\Http\Data\ProcessProgressData;
use App\Http\Enums\StateTone;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The one value a card shows beside its title: a text, such as 12 of 30, or how long its record ran, counted from its
 * start while it runs, in words such as Passed · :time. Its tone is only how it looks: whether the record waits for the viewer is a fact of
 * its own.
 */
#[TypeScript]
final class RecordCardValueData extends JournalData
{
    /**
     * @param  Option<string>  $text
     * @param  Option<int>  $elapsedMs  how long a record that ended ran
     * @param  Option<string>  $phrase  the words around the time, with :time where it stands
     * @param  StateTone  $tone
     * @param  Option<ProcessMemoryData>  $memory  what a process holds or needs, shown behind the value
     * @param  Option<ProcessProgressData>  $progress  how far a running process is, shown as a bar
     * @param  Option<string>  $processId  the running process whose progress the page keeps reading
     * @param  Option<string>  $runningSince  when a record that runs started
     * @param  bool  $isWaitingForViewer  whether the record goes on only once the viewer did something
     */
    private function __construct(
        public readonly Option $text,
        public readonly Option $elapsedMs,
        public readonly Option $phrase = new None(),
        public readonly StateTone $tone = StateTone::Quiet,
        public readonly Option $memory = new None(),
        public readonly Option $progress = new None(),
        public readonly Option $processId = new None(),
        public readonly Option $runningSince = new None(),
        public readonly bool $isWaitingForViewer = false,
    ) {}

    /**
     * A value written out, such as 12 of 30.
     */
    public static function text(string $text): self
    {
        return new self(new Some($text), new None());
    }

    /**
     * That the running process waits for something elsewhere, without a clock.
     */
    public static function waiting(string $text, string $processId): self
    {
        return new self(new Some($text), new None(), tone: StateTone::Waiting, processId: new Some($processId));
    }

    /**
     * That the record waits for the viewer.
     */
    public static function waitsForViewer(): self
    {
        return new self(
            new Some(__('chat.card_value.waits_for_you')),
            new None(),
            tone: StateTone::Waiting,
            isWaitingForViewer: true,
        );
    }

    /**
     * The same value in other words.
     */
    public function withText(string $text): self
    {
        return clone ($this, ['text' => new Some($text)]);
    }

    /**
     * How long the record runs, which the page counts from its start.
     */
    public static function running(string $startedAt, string $phrase): self
    {
        return new self(new None(), new None(), new Some($phrase), StateTone::Busy, runningSince: new Some($startedAt));
    }

    /**
     * The same value with the memory of its process behind it.
     *
     * @param  Option<ProcessMemoryData>  $memory
     * @return self
     */
    public function withMemory(Option $memory): self
    {
        return clone ($this, ['memory' => $memory]);
    }

    /**
     * The same value for the running process, with a bar once it prints how far it is.
     *
     * @param  string  $processId
     * @param  Option<ProcessProgressData>  $progress
     * @return self
     */
    public function ofProcess(string $processId, Option $progress): self
    {
        return clone ($this, [
            'progress' => $progress,
            'processId' => new Some($processId),
        ]);
    }

    /**
     * How long the record ran until it ended, in the words of the phrase.
     */
    public static function ended(int $elapsedMs, string $phrase, StateTone $tone = StateTone::Quiet): self
    {
        return new self(new None(), new Some($elapsedMs), new Some($phrase), $tone);
    }
}
