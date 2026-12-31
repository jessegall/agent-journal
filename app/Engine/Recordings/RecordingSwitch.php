<?php

declare(strict_types=1);

namespace App\Engine\Recordings;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Recordings\Dto\Recording;
use App\Engine\Utils\Contracts\SharedValues;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;

/**
 * Says to every program which recording runs, until the end of its time.
 */
final readonly class RecordingSwitch
{
    private const string KEY = 'recording';

    public function __construct(private SharedValues $values) {}

    /**
     * Starts a recording of so many minutes.
     */
    public function start(int $minutes): Recording
    {
        $recording = new Recording(Str::lower((string) Str::ulid()), CarbonImmutable::now()->addMinutes($minutes));
        $kept = [$recording->id, $recording->endsAt->toIso8601String()];

        $this->values->change(self::KEY, $minutes * 60, static fn (): array => $kept);

        return $recording;
    }

    /**
     * The recording that runs; none when there is none, or its time is over.
     *
     * @return Option<Recording>
     */
    public function running(): Option
    {
        $kept = $this->values->read(self::KEY);

        if ($kept === []) {
            return new None();
        }

        [$id, $endsAt] = $kept;

        return new Some(new Recording($id, CarbonImmutable::parse($endsAt)))
            ->filterNot(static fn (Recording $recording): bool => $recording->isOver());
    }

    /**
     * Ends the recording that runs.
     */
    public function end(): void
    {
        $this->values->change(self::KEY, 1, static fn (): array => []);
    }
}
