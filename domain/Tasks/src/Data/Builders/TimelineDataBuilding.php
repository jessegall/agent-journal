<?php

declare(strict_types=1);

namespace Domain\Tasks\Data\Builders;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Exceptions\BuildIncomplete;
use App\Engine\Data\ValueBuilding;
use App\Engine\Options\Option;
use Domain\Tasks\Data\TimelineData;

/**
 * Builds a TimelineData one value at a time; written by data-builder, do not edit by hand.
 */
#[Generated('data-builder')]
final class TimelineDataBuilding extends ValueBuilding
{
    /**
     * The values the class cannot be built without.
     */
    private const array REQUIRED = ['title', 'count', 'moreLabel', 'importantLabel', 'importantOnlyLabel', 'emptyText'];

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
     * The builder with the entries set.
     *
     * @param  array<mixed>  $entries
     * @return self
     */
    public function entries(array $entries): self
    {
        return $this->with('entries', $entries);
    }

    /**
     * The builder with the count set.
     *
     * @param  int  $count
     * @return self
     */
    public function count(int $count): self
    {
        return $this->with('count', $count);
    }

    /**
     * The builder with the has important set.
     *
     * @param  bool  $hasImportant
     * @return self
     */
    public function hasImportant(bool $hasImportant): self
    {
        return $this->with('hasImportant', $hasImportant);
    }

    /**
     * The builder with the is important only set.
     *
     * @param  bool  $isImportantOnly
     * @return self
     */
    public function isImportantOnly(bool $isImportantOnly): self
    {
        return $this->with('isImportantOnly', $isImportantOnly);
    }

    /**
     * The builder with the next line count set.
     *
     * @param  Option<int>|int  $nextLineCount
     * @return self
     */
    public function nextLineCount(mixed $nextLineCount): self
    {
        return $this->with('nextLineCount', $nextLineCount);
    }

    /**
     * The builder with the more label set.
     *
     * @param  string  $moreLabel
     * @return self
     */
    public function moreLabel(string $moreLabel): self
    {
        return $this->with('moreLabel', $moreLabel);
    }

    /**
     * The builder with the important label set.
     *
     * @param  string  $importantLabel
     * @return self
     */
    public function importantLabel(string $importantLabel): self
    {
        return $this->with('importantLabel', $importantLabel);
    }

    /**
     * The builder with the important only label set.
     *
     * @param  string  $importantOnlyLabel
     * @return self
     */
    public function importantOnlyLabel(string $importantOnlyLabel): self
    {
        return $this->with('importantOnlyLabel', $importantOnlyLabel);
    }

    /**
     * The builder with the empty text set.
     *
     * @param  string  $emptyText
     * @return self
     */
    public function emptyText(string $emptyText): self
    {
        return $this->with('emptyText', $emptyText);
    }

    /**
     * The TimelineData of the values set; refused while a required value is missing.
     *
     * @return TimelineData
     *
     * @throws BuildIncomplete
     */
    public function build(): TimelineData
    {
        return $this->built(TimelineData::class, self::REQUIRED);
    }
}
