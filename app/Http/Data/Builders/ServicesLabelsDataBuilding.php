<?php

declare(strict_types=1);

namespace App\Http\Data\Builders;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Exceptions\BuildIncomplete;
use App\Engine\Data\ValueBuilding;
use App\Http\Data\ServicesLabelsData;

/**
 * Builds a ServicesLabelsData one value at a time; written by data-builder, do not edit by hand.
 */
#[Generated('data-builder')]
final class ServicesLabelsDataBuilding extends ValueBuilding
{
    /**
     * The values the class cannot be built without.
     */
    private const array REQUIRED = [
        'engineTab',
        'agentsTab',
        'service',
        'status',
        'health',
        'since',
        'restarts',
        'cpu',
        'memory',
        'container',
        'purpose',
        'reported',
        'notReported',
        'noAgentsTitle',
        'noAgentsText',
        'copyLog',
        'emptyLog',
    ];

    /**
     * The builder with the engine tab set.
     */
    public function engineTab(string $engineTab): self
    {
        return $this->with('engineTab', $engineTab);
    }

    /**
     * The builder with the agents tab set.
     */
    public function agentsTab(string $agentsTab): self
    {
        return $this->with('agentsTab', $agentsTab);
    }

    /**
     * The builder with the service set.
     */
    public function service(string $service): self
    {
        return $this->with('service', $service);
    }

    /**
     * The builder with the status set.
     */
    public function status(string $status): self
    {
        return $this->with('status', $status);
    }

    /**
     * The builder with the health set.
     */
    public function health(string $health): self
    {
        return $this->with('health', $health);
    }

    /**
     * The builder with the since set.
     */
    public function since(string $since): self
    {
        return $this->with('since', $since);
    }

    /**
     * The builder with the restarts set.
     */
    public function restarts(string $restarts): self
    {
        return $this->with('restarts', $restarts);
    }

    /**
     * The builder with the cpu set.
     */
    public function cpu(string $cpu): self
    {
        return $this->with('cpu', $cpu);
    }

    /**
     * The builder with the memory set.
     */
    public function memory(string $memory): self
    {
        return $this->with('memory', $memory);
    }

    /**
     * The builder with the container set.
     */
    public function container(string $container): self
    {
        return $this->with('container', $container);
    }

    /**
     * The builder with the purpose set.
     */
    public function purpose(string $purpose): self
    {
        return $this->with('purpose', $purpose);
    }

    /**
     * The builder with the reported set.
     */
    public function reported(string $reported): self
    {
        return $this->with('reported', $reported);
    }

    /**
     * The builder with the not reported set.
     */
    public function notReported(string $notReported): self
    {
        return $this->with('notReported', $notReported);
    }

    /**
     * The builder with the no agents title set.
     */
    public function noAgentsTitle(string $noAgentsTitle): self
    {
        return $this->with('noAgentsTitle', $noAgentsTitle);
    }

    /**
     * The builder with the no agents text set.
     */
    public function noAgentsText(string $noAgentsText): self
    {
        return $this->with('noAgentsText', $noAgentsText);
    }

    /**
     * The builder with the copy log set.
     */
    public function copyLog(string $copyLog): self
    {
        return $this->with('copyLog', $copyLog);
    }

    /**
     * The builder with the empty log set.
     */
    public function emptyLog(string $emptyLog): self
    {
        return $this->with('emptyLog', $emptyLog);
    }

    /**
     * The ServicesLabelsData of the values set; refused while a required value is missing.
     *
     * @return ServicesLabelsData
     *
     * @throws BuildIncomplete
     */
    public function build(): ServicesLabelsData
    {
        return $this->built(ServicesLabelsData::class, self::REQUIRED);
    }
}
