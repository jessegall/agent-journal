<?php

declare(strict_types=1);

namespace Tests\Support\Journal;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Recordings\Contracts\RecordedLines;
use App\Engine\Recordings\Data\RecordedMessageData;
use Closure;
use Illuminate\Support\Carbon;
use Override;

/**
 * The lines of a recording in the memory of a test. Waiting for one lets the seconds pass at once.
 */
final class MemoryRecordedLines implements RecordedLines
{
    /**
     * Every command, event and refusal added, the first first.
     *
     * @var list<RecordedMessageData>
     */
    public array $added = [];

    /**
     * What waits to be taken, with how far the chains are.
     *
     * @var list<RecordedMessageData>
     */
    private array $waiting = [];

    /**
     * @param  Closure(): mixed  $meanwhile  what other programs do each time the lines are waited for
     */
    public function __construct(private readonly Closure $meanwhile = static function (): void {}) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function add(string $recordingId, RecordedMessageData $message): int
    {
        $isProgress = $message->type->isProgress();
        $number = $isProgress ? 0 : count($this->added) + 1;

        // As text and back, as Redis keeps it.
        $line = RecordedMessageData::from($message->withNumber($number)->toJson());

        $this->waiting[] = $line;

        if (! $isProgress) {
            $this->added[] = $line;
        }

        return $number;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function take(string $recordingId, int $seconds): Option
    {
        if ($this->waiting === []) {
            ($this->meanwhile)();
        }

        if ($this->waiting === []) {
            Carbon::setTestNow(Carbon::now()->addSeconds($seconds));

            return new None();
        }

        return new Some(array_shift($this->waiting));
    }
}
