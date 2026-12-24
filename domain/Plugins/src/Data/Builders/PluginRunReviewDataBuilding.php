<?php

declare(strict_types=1);

namespace Domain\Plugins\Data\Builders;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Exceptions\BuildIncomplete;
use App\Engine\Data\ValueBuilding;
use App\Engine\Options\Option;
use Carbon\CarbonImmutable;
use Domain\Plugins\Data\PluginRunReviewData;
use Domain\Plugins\Data\StateLabelData;
use Domain\Plugins\Enums\ReviewStatus;

/**
 * Builds a PluginRunReviewData one value at a time; written by data-builder, do not edit by hand.
 */
#[Generated('data-builder')]
final class PluginRunReviewDataBuilding extends ValueBuilding
{
    /**
     * The values the class cannot be built without.
     */
    private const array REQUIRED = ['id', 'state', 'label', 'agent', 'model', 'time', 'at'];

    /**
     * The builder with the id set.
     *
     * @param  string  $id
     * @return self
     */
    public function id(string $id): self
    {
        return $this->with('id', $id);
    }

    /**
     * The builder with the state set.
     *
     * @param  ReviewStatus  $state
     * @return self
     */
    public function state(ReviewStatus $state): self
    {
        return $this->with('state', $state);
    }

    /**
     * The builder with the label set.
     *
     * @param  StateLabelData  $label
     * @return self
     */
    public function label(StateLabelData $label): self
    {
        return $this->with('label', $label);
    }

    /**
     * The builder with the agent set.
     *
     * @param  string  $agent
     * @return self
     */
    public function agent(string $agent): self
    {
        return $this->with('agent', $agent);
    }

    /**
     * The builder with the model set.
     *
     * @param  string  $model
     * @return self
     */
    public function model(string $model): self
    {
        return $this->with('model', $model);
    }

    /**
     * The builder with the time set.
     *
     * @param  string  $time
     * @return self
     */
    public function time(string $time): self
    {
        return $this->with('time', $time);
    }

    /**
     * The builder with the at set.
     *
     * @param  CarbonImmutable  $at
     * @return self
     */
    public function at(CarbonImmutable $at): self
    {
        return $this->with('at', $at);
    }

    /**
     * The builder with the summary set.
     *
     * @param  Option<string>|string  $summary
     * @return self
     */
    public function summary(mixed $summary): self
    {
        return $this->with('summary', $summary);
    }

    /**
     * The builder with the remarks set.
     *
     * @param  array<mixed>  $remarks
     * @return self
     */
    public function remarks(array $remarks): self
    {
        return $this->with('remarks', $remarks);
    }

    /**
     * The builder with the stop href set.
     *
     * @param  Option<string>|string  $stopHref
     * @return self
     */
    public function stopHref(mixed $stopHref): self
    {
        return $this->with('stopHref', $stopHref);
    }

    /**
     * The builder with the chat href set.
     *
     * @param  Option<string>|string  $chatHref
     * @return self
     */
    public function chatHref(mixed $chatHref): self
    {
        return $this->with('chatHref', $chatHref);
    }

    /**
     * The PluginRunReviewData of the values set; refused while a required value is missing.
     *
     * @return PluginRunReviewData
     *
     * @throws BuildIncomplete
     */
    public function build(): PluginRunReviewData
    {
        return $this->built(PluginRunReviewData::class, self::REQUIRED);
    }
}
