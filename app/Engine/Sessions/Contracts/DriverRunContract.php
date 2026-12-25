<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Contracts;

use App\Engine\Domains\Contracts\ApiRecord;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Options\Option;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Enums\DriverRunType;
use Illuminate\Support\Carbon;

/**
 * A run of a driver as others get it: whose it is, what it works for and how far it is.
 */
interface DriverRunContract extends ApiRecord
{
    /**
     * The actor whose driver runs.
     */
    public string $actorId { get; }

    /**
     * The record it works for.
     */
    public string $subject { get; }

    /**
     * Whether it is one turn, or a terminal that stays open between turns.
     */
    public DriverRunType $type { get; }

    /**
     * The driver it is on.
     *
     * @var class-string<Driver>
     */
    public string $driver { get; }

    /**
     * When it started.
     */
    public Carbon $createdAt { get; }

    /**
     * The turn it is in; none before the first one.
     *
     * @var Option<string>
     */
    public Option $currentTurnId { get; }

    /**
     * Whether it is over.
     */
    public bool $isEnded { get; }

    /**
     * Whether someone requested it to stop.
     */
    public bool $isStopRequested { get; }

    /**
     * How full its context is, in whole percent; none before its driver reported that.
     *
     * @var Option<int>
     */
    public Option $contextPercent { get; }

    /**
     * At how many tokens its context is full; none before its driver reported that.
     *
     * @var Option<int>
     */
    public Option $contextWindow { get; }

    /**
     * Where it works: its own id, its actor and its subject.
     */
    public function origin(): RunOrigin;
}
