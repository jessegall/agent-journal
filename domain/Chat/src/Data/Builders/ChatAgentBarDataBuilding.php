<?php

declare(strict_types=1);

namespace Domain\Chat\Data\Builders;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Exceptions\BuildIncomplete;
use App\Engine\Data\ValueBuilding;
use App\Engine\Options\Option;
use Domain\Chat\Data\AgentChangeData;
use Domain\Chat\Data\ChatAgentBarData;
use Domain\Chat\Data\ChatAgentData;
use Domain\Chat\Data\ChatStopData;
use Domain\Chat\Data\ProjectLocationData;

/**
 * Builds a ChatAgentBarData one value at a time; written by data-builder, do not edit by hand.
 */
#[Generated('data-builder')]
final class ChatAgentBarDataBuilding extends ValueBuilding
{
    /**
     * The values the class cannot be built without.
     */
    private const array REQUIRED = ['restingLabel', 'workingLabel', 'thinkingLabel', 'waitingLabel', 'stoppingLabel'];

    /**
     * The builder with the resting label set.
     *
     * @param  string  $restingLabel
     * @return self
     */
    public function restingLabel(string $restingLabel): self
    {
        return $this->with('restingLabel', $restingLabel);
    }

    /**
     * The builder with the agent set.
     *
     * @param  Option<ChatAgentData>|ChatAgentData  $agent
     * @return self
     */
    public function agent(mixed $agent): self
    {
        return $this->with('agent', $agent);
    }

    /**
     * The builder with the working label set.
     *
     * @param  string  $workingLabel
     * @return self
     */
    public function workingLabel(string $workingLabel): self
    {
        return $this->with('workingLabel', $workingLabel);
    }

    /**
     * The builder with the thinking label set.
     *
     * @param  string  $thinkingLabel
     * @return self
     */
    public function thinkingLabel(string $thinkingLabel): self
    {
        return $this->with('thinkingLabel', $thinkingLabel);
    }

    /**
     * The builder with the stop set.
     *
     * @param  Option<ChatStopData>|ChatStopData  $stop
     * @return self
     */
    public function stop(mixed $stop): self
    {
        return $this->with('stop', $stop);
    }

    /**
     * The builder with the waiting label set.
     *
     * @param  string  $waitingLabel
     * @return self
     */
    public function waitingLabel(string $waitingLabel): self
    {
        return $this->with('waitingLabel', $waitingLabel);
    }

    /**
     * The builder with the waiting for set.
     *
     * @param  Option<string>|string  $waitingFor
     * @return self
     */
    public function waitingFor(mixed $waitingFor): self
    {
        return $this->with('waitingFor', $waitingFor);
    }

    /**
     * The builder with the stopping label set.
     *
     * @param  string  $stoppingLabel
     * @return self
     */
    public function stoppingLabel(string $stoppingLabel): self
    {
        return $this->with('stoppingLabel', $stoppingLabel);
    }

    /**
     * The builder with the is offline set.
     *
     * @param  bool  $isOffline
     * @return self
     */
    public function isOffline(bool $isOffline): self
    {
        return $this->with('isOffline', $isOffline);
    }

    /**
     * The builder with the start line set.
     *
     * @param  Option<string>|string  $startLine
     * @return self
     */
    public function startLine(mixed $startLine): self
    {
        return $this->with('startLine', $startLine);
    }

    /**
     * The builder with the location set.
     *
     * @param  Option<ProjectLocationData>|ProjectLocationData  $location
     * @return self
     */
    public function location(mixed $location): self
    {
        return $this->with('location', $location);
    }

    /**
     * The builder with the branch set.
     *
     * @param  Option<string>|string  $branch
     * @return self
     */
    public function branch(mixed $branch): self
    {
        return $this->with('branch', $branch);
    }

    /**
     * The builder with the change set.
     *
     * @param  Option<AgentChangeData>|AgentChangeData  $change
     * @return self
     */
    public function change(mixed $change): self
    {
        return $this->with('change', $change);
    }

    /**
     * The ChatAgentBarData of the values set; refused while a required value is missing.
     *
     * @return ChatAgentBarData
     *
     * @throws BuildIncomplete
     */
    public function build(): ChatAgentBarData
    {
        return $this->built(ChatAgentBarData::class, self::REQUIRED);
    }
}
