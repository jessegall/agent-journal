<?php

declare(strict_types=1);

namespace App\Http\Data\Builders;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Exceptions\BuildIncomplete;
use App\Engine\Data\ValueBuilding;
use App\Engine\Options\Option;
use App\Engine\Updates\Enums\UpdateBarStatus;
use App\Http\Data\PageActionData;
use App\Http\Data\UpdateBarData;

/**
 * Builds a UpdateBarData one value at a time; written by data-builder, do not edit by hand.
 */
#[Generated('data-builder')]
final class UpdateBarDataBuilding extends ValueBuilding
{
    /**
     * The values the class cannot be built without.
     */
    private const array REQUIRED = ['status', 'headline', 'stepNumber', 'reloadLabel', 'closeLabel'];

    /**
     * The builder with the status set.
     *
     * @param  UpdateBarStatus  $status
     * @return self
     */
    public function status(UpdateBarStatus $status): self
    {
        return $this->with('status', $status);
    }

    /**
     * The builder with the headline set.
     *
     * @param  string  $headline
     * @return self
     */
    public function headline(string $headline): self
    {
        return $this->with('headline', $headline);
    }

    /**
     * The builder with the detail set.
     *
     * @param  Option<string>|string  $detail
     * @return self
     */
    public function detail(mixed $detail): self
    {
        return $this->with('detail', $detail);
    }

    /**
     * The builder with the steps set.
     *
     * @param  list<string>  $steps
     * @return self
     */
    public function steps(array $steps): self
    {
        return $this->with('steps', $steps);
    }

    /**
     * The builder with the step number set.
     *
     * @param  int  $stepNumber
     * @return self
     */
    public function stepNumber(int $stepNumber): self
    {
        return $this->with('stepNumber', $stepNumber);
    }

    /**
     * The builder with the step label set.
     *
     * @param  Option<string>|string  $stepLabel
     * @return self
     */
    public function stepLabel(mixed $stepLabel): self
    {
        return $this->with('stepLabel', $stepLabel);
    }

    /**
     * The builder with the started at set.
     *
     * @param  Option<string>|string  $startedAt
     * @return self
     */
    public function startedAt(mixed $startedAt): self
    {
        return $this->with('startedAt', $startedAt);
    }

    /**
     * The builder with the log action set.
     *
     * @param  Option<PageActionData>|PageActionData  $logAction
     * @return self
     */
    public function logAction(mixed $logAction): self
    {
        return $this->with('logAction', $logAction);
    }

    /**
     * The builder with the action set.
     *
     * @param  Option<PageActionData>|PageActionData  $action
     * @return self
     */
    public function action(mixed $action): self
    {
        return $this->with('action', $action);
    }

    /**
     * The builder with the reload label set.
     *
     * @param  string  $reloadLabel
     * @return self
     */
    public function reloadLabel(string $reloadLabel): self
    {
        return $this->with('reloadLabel', $reloadLabel);
    }

    /**
     * The builder with the close label set.
     *
     * @param  string  $closeLabel
     * @return self
     */
    public function closeLabel(string $closeLabel): self
    {
        return $this->with('closeLabel', $closeLabel);
    }

    /**
     * The builder with the heartbeat at set.
     *
     * @param  Option<string>|string  $heartbeatAt
     * @return self
     */
    public function heartbeatAt(mixed $heartbeatAt): self
    {
        return $this->with('heartbeatAt', $heartbeatAt);
    }

    /**
     * The builder with the silent label set.
     *
     * @param  Option<string>|string  $silentLabel
     * @return self
     */
    public function silentLabel(mixed $silentLabel): self
    {
        return $this->with('silentLabel', $silentLabel);
    }

    /**
     * The UpdateBarData of the values set; refused while a required value is missing.
     *
     * @return UpdateBarData
     *
     * @throws BuildIncomplete
     */
    public function build(): UpdateBarData
    {
        return $this->built(UpdateBarData::class, self::REQUIRED);
    }
}
