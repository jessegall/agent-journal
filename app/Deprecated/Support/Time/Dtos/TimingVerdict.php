<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Time\Dtos;

use App\Agents\Dtos\AgentText;
use Spatie\LaravelData\Dto;

/**
 * Whether a test or check may start now: allowed, or refused while the caller's plan phase still
 * has open or started tasks, naming the plan, the phase and those tasks.
 *
 * @deprecated
 */
final class TimingVerdict extends Dto
{
    /**
     * @param  list<int>  $unfinishedTasks  the numbers of the phase's open and started tasks
     */
    private function __construct(
        public readonly int $plan,
        public readonly int $phase,
        public readonly array $unfinishedTasks,
    ) {}

    public static function allowed(): self
    {
        return new self(0, 0, []);
    }

    /**
     * @param  list<int>  $unfinishedTasks
     */
    public static function refused(int $plan, int $phase, array $unfinishedTasks): self
    {
        return new self($plan, $phase, $unfinishedTasks);
    }

    public function isAllowed(): bool
    {
        return $this->unfinishedTasks === [];
    }

    public function reason(): AgentText
    {
        $taskNames = array_map(fn (int $task) => "task {$task}", $this->unfinishedTasks);
        $tasks = implode(', ', $taskNames);

        return AgentText::of(
            'core.shell.phase_timing',
            ['plan' => $this->plan, 'phase' => $this->phase, 'tasks' => $tasks],
        );
    }
}
