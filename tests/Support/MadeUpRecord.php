<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Engine\Goals\Contracts\ConditionalGoal;
use App\Engine\Goals\Contracts\Goal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Override;
use Throwable;

/**
 * The record of a made-up goal: a test says whether it is still needed.
 */
final class MadeUpRecord implements ConditionalGoal, Goal
{
    public bool $isStillNeeded = true;

    /**
     * What it throws when asked whether it is needed.
     *
     * @var Option<Throwable>
     */
    public Option $failure;

    public function __construct(private readonly int $priority = 20)
    {
        $this->failure = new None();
    }

    #[Override]
    public function priority(): int
    {
        return $this->priority;
    }

    #[Override]
    public function isNeeded(): bool
    {
        foreach ($this->failure as $thrown) {
            throw $thrown;
        }

        return $this->isStillNeeded;
    }
}
