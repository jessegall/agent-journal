<?php

declare(strict_types=1);

namespace App\Engine\Shell\Segments\Dtos;

use App\Engine\Data\JournalDto;
use App\Engine\States\Contracts\Awaitable;
use Carbon\CarbonInterface;
use Override;
use PhpOption\Option;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * When one wrapped segment of a shell line started and stopped, with its text and the code it ended with.
 */
final class ShellSegmentTime extends JournalDto implements Awaitable
{
    /**
     * @param  string  $id
     * @param  string  $text
     * @param  Option<float>  $startedAt  seconds since the epoch
     * @param  Option<float>  $stoppedAt  seconds since the epoch
     * @param  Option<int>  $exitCode
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $text,
        public readonly Option $startedAt,
        public readonly Option $stoppedAt,
        public readonly Option $exitCode,
    ) {}

    /**
     * Whether the segment started at the time or after it, and did not stop yet.
     */
    public function isRunningSince(CarbonInterface $since): bool
    {
        $startedAt = $this->startedAt->filter(static fn (float $at): bool => $at >= $since->getTimestamp());

        return $startedAt->isDefined() && $this->stoppedAt->isEmpty();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function allowsAwait(): bool
    {
        return $this->startedAt->isDefined() && $this->stoppedAt->isEmpty();
    }
}
