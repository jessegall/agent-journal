<?php

declare(strict_types=1);

namespace App\Http\Data\Builders;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Exceptions\BuildIncomplete;
use App\Engine\Data\ValueBuilding;
use App\Engine\Options\Option;
use App\Http\Data\EngineServiceItemData;

/**
 * Builds a EngineServiceItemData one value at a time; written by data-builder, do not edit by hand.
 */
#[Generated('data-builder')]
final class EngineServiceItemDataBuilding extends ValueBuilding
{
    /**
     * The values the class cannot be built without.
     */
    private const array REQUIRED = [
        'container',
        'name',
        'isRunning',
        'statusLabel',
        'startedAt',
        'restarts',
        'logHref',
    ];

    /**
     * The builder with the container set.
     *
     * @param  string  $container
     * @return self
     */
    public function container(string $container): self
    {
        return $this->with('container', $container);
    }

    /**
     * The builder with the name set.
     *
     * @param  string  $name
     * @return self
     */
    public function name(string $name): self
    {
        return $this->with('name', $name);
    }

    /**
     * The builder with the is running set.
     *
     * @param  bool  $isRunning
     * @return self
     */
    public function isRunning(bool $isRunning): self
    {
        return $this->with('isRunning', $isRunning);
    }

    /**
     * The builder with the status label set.
     *
     * @param  string  $statusLabel
     * @return self
     */
    public function statusLabel(string $statusLabel): self
    {
        return $this->with('statusLabel', $statusLabel);
    }

    /**
     * The builder with the started at set.
     *
     * @param  string  $startedAt
     * @return self
     */
    public function startedAt(string $startedAt): self
    {
        return $this->with('startedAt', $startedAt);
    }

    /**
     * The builder with the restarts set.
     *
     * @param  int  $restarts
     * @return self
     */
    public function restarts(int $restarts): self
    {
        return $this->with('restarts', $restarts);
    }

    /**
     * The builder with the log href set.
     *
     * @param  string  $logHref
     * @return self
     */
    public function logHref(string $logHref): self
    {
        return $this->with('logHref', $logHref);
    }

    /**
     * The builder with the role set.
     *
     * @param  Option<string>|string  $role
     * @return self
     */
    public function role(mixed $role): self
    {
        return $this->with('role', $role);
    }

    /**
     * The builder with the health set.
     *
     * @param  Option<string>|string  $health
     * @return self
     */
    public function health(mixed $health): self
    {
        return $this->with('health', $health);
    }

    /**
     * The builder with the cpu set.
     *
     * @param  Option<string>|string  $cpu
     * @return self
     */
    public function cpu(mixed $cpu): self
    {
        return $this->with('cpu', $cpu);
    }

    /**
     * The builder with the memory set.
     *
     * @param  Option<string>|string  $memory
     * @return self
     */
    public function memory(mixed $memory): self
    {
        return $this->with('memory', $memory);
    }

    /**
     * The EngineServiceItemData of the values set; refused while a required value is missing.
     *
     * @return EngineServiceItemData
     *
     * @throws BuildIncomplete
     */
    public function build(): EngineServiceItemData
    {
        return $this->built(EngineServiceItemData::class, self::REQUIRED);
    }
}
