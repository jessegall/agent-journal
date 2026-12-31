<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tunnels;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\JournalLinks\Enums\TunnelStatus;
use Domain\JournalLinks\Resources\JournalTunnelResource;
use Illuminate\Support\Carbon;

/**
 * How often the program of a tunnel failed to open since the tunnel was last asked to start.
 */
final readonly class FailedStarts
{
    /**
     * After how many seconds each of the first tries follows, before the tunnel shows that it couldn't start.
     */
    private const array PAUSES = [0, 5, 15, 30];

    /**
     * After how many seconds every later try follows.
     */
    private const int LATER_PAUSE = 60;

    /**
     * After how many seconds open a tunnel that ends counts as a first failure again.
     */
    private const int HELD_SECONDS = 60;

    private function __construct(
        private string $request,
        private int $count,
    ) {}

    /**
     * One failure more than before; the first one when the tunnel had held or was asked to start since.
     *
     * @param  JournalTunnelResource  $tunnel
     * @param  Option<self>  $before
     * @return self
     */
    public static function after(JournalTunnelResource $tunnel, Option $before = new None()): self
    {
        $count = $before
            ->filter(static fn (self $failed): bool => $failed->goesOn($tunnel))
            ->map(static fn (self $failed): int => $failed->count)
            ->getOrElse(0);

        return new self(self::requestOf($tunnel), $count + 1);
    }

    /**
     * The same failures, for the tunnel as it is after it was set to start again by itself.
     */
    public function carriedTo(JournalTunnelResource $tunnel): self
    {
        return new self(self::requestOf($tunnel), $this->count);
    }

    /**
     * Whether nobody had the tunnel start since these failures.
     */
    public function isFor(JournalTunnelResource $tunnel): bool
    {
        return $this->request === self::requestOf($tunnel);
    }

    /**
     * Whether another try follows before anything is shown.
     */
    public function isQuiet(): bool
    {
        return $this->count <= count(self::PAUSES);
    }

    /**
     * After how many seconds the next try follows.
     */
    public function pause(): int
    {
        return Option::fromArraysValue(self::PAUSES, $this->count - 1)->getOrElse(self::LATER_PAUSE);
    }

    /**
     * Whether a failure of the tunnel now follows on these: it was not open for long, and nobody had it start since.
     */
    private function goesOn(JournalTunnelResource $tunnel): bool
    {
        if ($tunnel->state->is(TunnelStatus::Open)) {
            return ! self::hasHeld($tunnel);
        }

        return $tunnel->state->is(TunnelStatus::Stopped) || $this->isFor($tunnel);
    }

    /**
     * Whether an open tunnel stayed open for a while.
     */
    private static function hasHeld(JournalTunnelResource $tunnel): bool
    {
        return $tunnel->changedAt
            ->filter(static fn (string $at): bool => Carbon::parse($at)->addSeconds(self::HELD_SECONDS)->isPast())
            ->isDefined();
    }

    /**
     * What changes each time the tunnel is asked to start.
     */
    private static function requestOf(JournalTunnelResource $tunnel): string
    {
        return implode(' ', [$tunnel->id, $tunnel->name, ...$tunnel->keyReference, ...$tunnel->changedAt]);
    }
}
