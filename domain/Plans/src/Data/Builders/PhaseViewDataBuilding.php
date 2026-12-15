<?php

declare(strict_types=1);

namespace Domain\Plans\Data\Builders;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Exceptions\BuildIncomplete;
use App\Engine\Data\ValueBuilding;
use App\Http\Data\PageActionData;
use Domain\Plans\Data\PhaseViewData;

/**
 * Builds a PhaseViewData one value at a time; written by data-builder, do not edit by hand.
 */
#[Generated('data-builder')]
final class PhaseViewDataBuilding extends ValueBuilding
{
    /**
     * The values the class cannot be built without.
     */
    private const array REQUIRED = [
        'label',
        'title',
        'goal',
        'progress',
        'done',
        'total',
        'isCurrent',
        'isFinished',
        'tasks',
        'addTask',
    ];

    /**
     * The builder with the label set.
     *
     * @param  string  $label
     * @return self
     */
    public function label(string $label): self
    {
        return $this->with('label', $label);
    }

    /**
     * The builder with the title set.
     *
     * @param  string  $title
     * @return self
     */
    public function title(string $title): self
    {
        return $this->with('title', $title);
    }

    /**
     * The builder with the goal set.
     *
     * @param  string  $goal
     * @return self
     */
    public function goal(string $goal): self
    {
        return $this->with('goal', $goal);
    }

    /**
     * The builder with the progress set.
     *
     * @param  string  $progress
     * @return self
     */
    public function progress(string $progress): self
    {
        return $this->with('progress', $progress);
    }

    /**
     * The builder with the done set.
     *
     * @param  int  $done
     * @return self
     */
    public function done(int $done): self
    {
        return $this->with('done', $done);
    }

    /**
     * The builder with the total set.
     *
     * @param  int  $total
     * @return self
     */
    public function total(int $total): self
    {
        return $this->with('total', $total);
    }

    /**
     * The builder with the is current set.
     *
     * @param  bool  $isCurrent
     * @return self
     */
    public function isCurrent(bool $isCurrent): self
    {
        return $this->with('isCurrent', $isCurrent);
    }

    /**
     * The builder with the is finished set.
     *
     * @param  bool  $isFinished
     * @return self
     */
    public function isFinished(bool $isFinished): self
    {
        return $this->with('isFinished', $isFinished);
    }

    /**
     * The builder with the tasks set.
     *
     * @param  array<mixed>  $tasks
     * @return self
     */
    public function tasks(array $tasks): self
    {
        return $this->with('tasks', $tasks);
    }

    /**
     * The builder with the add task set.
     *
     * @param  PageActionData  $addTask
     * @return self
     */
    public function addTask(PageActionData $addTask): self
    {
        return $this->with('addTask', $addTask);
    }

    /**
     * The PhaseViewData of the values set; refused while a required value is missing.
     *
     * @return PhaseViewData
     *
     * @throws BuildIncomplete
     */
    public function build(): PhaseViewData
    {
        return $this->built(PhaseViewData::class, self::REQUIRED);
    }
}
