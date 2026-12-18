<?php

declare(strict_types=1);

namespace App\Http\Data\Builders;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Exceptions\BuildIncomplete;
use App\Engine\Data\ValueBuilding;
use App\Engine\Updates\Enums\UpdateBarStatus;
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
    private const array REQUIRED = [
        'status',
        'headline',
        'detail',
        'steps',
        'stepNumber',
        'stepLabel',
        'startedAt',
        'logHref',
        'logLabel',
        'doneNote',
        'closeLabel',
    ];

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
     * @param  (string | null)  $detail
     * @return self
     */
    public function detail(string|null $detail = null): self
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
     * @param  (string | null)  $stepLabel
     * @return self
     */
    public function stepLabel(string|null $stepLabel = null): self
    {
        return $this->with('stepLabel', $stepLabel);
    }

    /**
     * The builder with the started at set.
     *
     * @param  (string | null)  $startedAt
     * @return self
     */
    public function startedAt(string|null $startedAt = null): self
    {
        return $this->with('startedAt', $startedAt);
    }

    /**
     * The builder with the log href set.
     *
     * @param  (string | null)  $logHref
     * @return self
     */
    public function logHref(string|null $logHref = null): self
    {
        return $this->with('logHref', $logHref);
    }

    /**
     * The builder with the log label set.
     *
     * @param  string  $logLabel
     * @return self
     */
    public function logLabel(string $logLabel): self
    {
        return $this->with('logLabel', $logLabel);
    }

    /**
     * The builder with the done note set.
     *
     * @param  string  $doneNote
     * @return self
     */
    public function doneNote(string $doneNote): self
    {
        return $this->with('doneNote', $doneNote);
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
