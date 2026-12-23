<?php

declare(strict_types=1);

namespace Domain\Chat\Data\Builders;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Exceptions\BuildIncomplete;
use App\Engine\Data\ValueBuilding;
use App\Engine\Options\Option;
use App\Enums\Icon;
use Carbon\CarbonImmutable;
use Domain\Chat\Data\ChatTerminalLineData;
use Domain\Chat\Data\SubagentActivityData;

/**
 * Builds a SubagentActivityData one value at a time; written by data-builder, do not edit by hand.
 */
#[Generated('data-builder')]
final class SubagentActivityDataBuilding extends ValueBuilding
{
    /**
     * The values the class cannot be built without.
     */
    private const array REQUIRED = ['key', 'icon', 'words', 'startedAt'];

    /**
     * The builder with the key set.
     *
     * @param  string  $key
     * @return self
     */
    public function key(string $key): self
    {
        return $this->with('key', $key);
    }

    /**
     * The builder with the icon set.
     *
     * @param  Icon  $icon
     * @return self
     */
    public function icon(Icon $icon): self
    {
        return $this->with('icon', $icon);
    }

    /**
     * The builder with the words set.
     *
     * @param  string  $words
     * @return self
     */
    public function words(string $words): self
    {
        return $this->with('words', $words);
    }

    /**
     * The builder with the is raw command set.
     *
     * @param  bool  $isRawCommand
     * @return self
     */
    public function isRawCommand(bool $isRawCommand): self
    {
        return $this->with('isRawCommand', $isRawCommand);
    }

    /**
     * The builder with the names set.
     *
     * @param  list<string>  $names
     * @return self
     */
    public function names(array $names): self
    {
        return $this->with('names', $names);
    }

    /**
     * The builder with the command set.
     *
     * @param  Option<ChatTerminalLineData>|ChatTerminalLineData  $command
     * @return self
     */
    public function command(mixed $command): self
    {
        return $this->with('command', $command);
    }

    /**
     * The builder with the opens to call set.
     *
     * @param  bool  $opensToCall
     * @return self
     */
    public function opensToCall(bool $opensToCall): self
    {
        return $this->with('opensToCall', $opensToCall);
    }

    /**
     * The builder with the failure set.
     *
     * @param  Option<string>|string  $failure
     * @return self
     */
    public function failure(mixed $failure): self
    {
        return $this->with('failure', $failure);
    }

    /**
     * The builder with the started at set.
     *
     * @param  CarbonImmutable  $startedAt
     * @return self
     */
    public function startedAt(CarbonImmutable $startedAt): self
    {
        return $this->with('startedAt', $startedAt);
    }

    /**
     * The builder with the finished at set.
     *
     * @param  Option<string>|string  $finishedAt
     * @return self
     */
    public function finishedAt(mixed $finishedAt): self
    {
        return $this->with('finishedAt', $finishedAt);
    }

    /**
     * The SubagentActivityData of the values set; refused while a required value is missing.
     *
     * @return SubagentActivityData
     *
     * @throws BuildIncomplete
     */
    public function build(): SubagentActivityData
    {
        return $this->built(SubagentActivityData::class, self::REQUIRED);
    }
}
