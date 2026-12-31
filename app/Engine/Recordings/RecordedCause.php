<?php

declare(strict_types=1);

namespace App\Engine\Recordings;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Closure;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Log\Context\Repository;

/**
 * The number of the line that led to the work done now, kept in Laravel's Context so it goes along with queued jobs.
 */
#[Scoped]
final readonly class RecordedCause
{
    private const string KEY = 'recorded_cause';

    public function __construct(private Repository $context) {}

    /**
     * The number; none for work that comes from outside, or from what another recording holds.
     *
     * @param  string  $recordingId
     * @return Option<int>
     */
    public function current(string $recordingId): Option
    {
        return Option::fromValue($this->context->getHidden(self::KEY))
            ->filter(static fn (array $kept): bool => $kept[0] === $recordingId)
            ->map(static fn (array $kept): int => $kept[1]);
    }

    /**
     * Does the work as what follows from the line, and goes on with the cause there was before.
     *
     * @template TResult
     *
     * @param  string  $recordingId
     * @param  Closure(): TResult  $work
     * @param  Option<int>  $number
     * @return TResult
     */
    public function during(string $recordingId, Closure $work, Option $number = new None()): mixed
    {
        $before = $this->current($recordingId);

        $this->follow($recordingId, $number);

        try {
            return $work();
        } finally {
            $this->follow($recordingId, $before);
        }
    }

    /**
     * Has the work from now on follow from nothing, as a turn of an agent does.
     */
    public function forget(): void
    {
        $this->context->forgetHidden(self::KEY);
    }

    /**
     * Has the work from now on follow from the line, or from nothing.
     *
     * @param  string  $recordingId
     * @param  Option<int>  $number
     */
    private function follow(string $recordingId, Option $number = new None()): void
    {
        $this->forget();

        foreach ($number as $line) {
            $this->context->addHidden(self::KEY, [$recordingId, $line]);
        }
    }
}
