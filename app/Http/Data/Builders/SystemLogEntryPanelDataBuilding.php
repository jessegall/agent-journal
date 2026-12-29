<?php

declare(strict_types=1);

namespace App\Http\Data\Builders;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Exceptions\BuildIncomplete;
use App\Engine\Data\ValueBuilding;
use App\Engine\SystemLog\Resources\SystemLogEntryResource;
use App\Http\Data\SystemLogEntryPanelData;

/**
 * Builds a SystemLogEntryPanelData one value at a time; written by data-builder, do not edit by hand.
 */
#[Generated('data-builder')]
final class SystemLogEntryPanelDataBuilding extends ValueBuilding
{
    /**
     * The values the class cannot be built without.
     */
    private const array REQUIRED = [
        'entry',
        'severityLabel',
        'sourceLabel',
        'timesLabel',
        'firstLabel',
        'lastLabel',
        'eachTimeLabel',
        'exceptionLabel',
        'fileLabel',
        'dataLabel',
        'traceLabel',
    ];

    /**
     * The builder with the entry set.
     */
    public function entry(SystemLogEntryResource $entry): self
    {
        return $this->with('entry', $entry);
    }

    /**
     * The builder with the severity label set.
     */
    public function severityLabel(string $severityLabel): self
    {
        return $this->with('severityLabel', $severityLabel);
    }

    /**
     * The builder with the source label set.
     */
    public function sourceLabel(string $sourceLabel): self
    {
        return $this->with('sourceLabel', $sourceLabel);
    }

    /**
     * The builder with the times label set.
     */
    public function timesLabel(string $timesLabel): self
    {
        return $this->with('timesLabel', $timesLabel);
    }

    /**
     * The builder with the first label set.
     */
    public function firstLabel(string $firstLabel): self
    {
        return $this->with('firstLabel', $firstLabel);
    }

    /**
     * The builder with the last label set.
     */
    public function lastLabel(string $lastLabel): self
    {
        return $this->with('lastLabel', $lastLabel);
    }

    /**
     * The builder with the each time label set.
     */
    public function eachTimeLabel(string $eachTimeLabel): self
    {
        return $this->with('eachTimeLabel', $eachTimeLabel);
    }

    /**
     * The builder with the exception label set.
     */
    public function exceptionLabel(string $exceptionLabel): self
    {
        return $this->with('exceptionLabel', $exceptionLabel);
    }

    /**
     * The builder with the file label set.
     */
    public function fileLabel(string $fileLabel): self
    {
        return $this->with('fileLabel', $fileLabel);
    }

    /**
     * The builder with the data label set.
     */
    public function dataLabel(string $dataLabel): self
    {
        return $this->with('dataLabel', $dataLabel);
    }

    /**
     * The builder with the trace label set.
     */
    public function traceLabel(string $traceLabel): self
    {
        return $this->with('traceLabel', $traceLabel);
    }

    /**
     * The SystemLogEntryPanelData of the values set; refused while a required value is missing.
     *
     * @return SystemLogEntryPanelData
     *
     * @throws BuildIncomplete
     */
    public function build(): SystemLogEntryPanelData
    {
        return $this->built(SystemLogEntryPanelData::class, self::REQUIRED);
    }
}
