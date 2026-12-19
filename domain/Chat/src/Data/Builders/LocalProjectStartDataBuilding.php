<?php

declare(strict_types=1);

namespace Domain\Chat\Data\Builders;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Exceptions\BuildIncomplete;
use App\Engine\Data\ValueBuilding;
use App\Engine\Options\Option;
use App\Http\Data\CreationOptionData;
use App\Http\Data\PageActionData;
use Domain\Chat\Data\LocalProjectStartData;

/**
 * Builds a LocalProjectStartData one value at a time; written by data-builder, do not edit by hand.
 */
#[Generated('data-builder')]
final class LocalProjectStartDataBuilding extends ValueBuilding
{
    /**
     * The values the class cannot be built without.
     */
    private const array REQUIRED = [
        'option',
        'startLabel',
        'createHref',
        'endedTitle',
        'endedText',
        'connectingTitle',
        'commandLine',
        'waitingLabel',
        'expiresLabel',
        'copyLabel',
        'copiedLabel',
        'cancelLabel',
        'cancelHref',
    ];

    /**
     * The builder with the option set.
     *
     * @param  CreationOptionData  $option
     * @return self
     */
    public function option(CreationOptionData $option): self
    {
        return $this->with('option', $option);
    }

    /**
     * The builder with the start label set.
     *
     * @param  string  $startLabel
     * @return self
     */
    public function startLabel(string $startLabel): self
    {
        return $this->with('startLabel', $startLabel);
    }

    /**
     * The builder with the create href set.
     *
     * @param  string  $createHref
     * @return self
     */
    public function createHref(string $createHref): self
    {
        return $this->with('createHref', $createHref);
    }

    /**
     * The builder with the command set.
     *
     * @param  Option<string>|string  $command
     * @return self
     */
    public function command(mixed $command): self
    {
        return $this->with('command', $command);
    }

    /**
     * The builder with the expires at set.
     *
     * @param  Option<string>|string  $expiresAt
     * @return self
     */
    public function expiresAt(mixed $expiresAt): self
    {
        return $this->with('expiresAt', $expiresAt);
    }

    /**
     * The builder with the renewal set.
     *
     * @param  Option<PageActionData>|PageActionData  $renewal
     * @return self
     */
    public function renewal(mixed $renewal): self
    {
        return $this->with('renewal', $renewal);
    }

    /**
     * The builder with the ended title set.
     *
     * @param  string  $endedTitle
     * @return self
     */
    public function endedTitle(string $endedTitle): self
    {
        return $this->with('endedTitle', $endedTitle);
    }

    /**
     * The builder with the ended text set.
     *
     * @param  string  $endedText
     * @return self
     */
    public function endedText(string $endedText): self
    {
        return $this->with('endedText', $endedText);
    }

    /**
     * The builder with the connecting title set.
     *
     * @param  string  $connectingTitle
     * @return self
     */
    public function connectingTitle(string $connectingTitle): self
    {
        return $this->with('connectingTitle', $connectingTitle);
    }

    /**
     * The builder with the command line set.
     *
     * @param  string  $commandLine
     * @return self
     */
    public function commandLine(string $commandLine): self
    {
        return $this->with('commandLine', $commandLine);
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
     * The builder with the expires label set.
     *
     * @param  string  $expiresLabel
     * @return self
     */
    public function expiresLabel(string $expiresLabel): self
    {
        return $this->with('expiresLabel', $expiresLabel);
    }

    /**
     * The builder with the copy label set.
     *
     * @param  string  $copyLabel
     * @return self
     */
    public function copyLabel(string $copyLabel): self
    {
        return $this->with('copyLabel', $copyLabel);
    }

    /**
     * The builder with the copied label set.
     *
     * @param  string  $copiedLabel
     * @return self
     */
    public function copiedLabel(string $copiedLabel): self
    {
        return $this->with('copiedLabel', $copiedLabel);
    }

    /**
     * The builder with the cancel label set.
     *
     * @param  string  $cancelLabel
     * @return self
     */
    public function cancelLabel(string $cancelLabel): self
    {
        return $this->with('cancelLabel', $cancelLabel);
    }

    /**
     * The builder with the cancel href set.
     *
     * @param  string  $cancelHref
     * @return self
     */
    public function cancelHref(string $cancelHref): self
    {
        return $this->with('cancelHref', $cancelHref);
    }

    /**
     * The builder with the project set.
     *
     * @param  Option<string>|string  $project
     * @return self
     */
    public function project(mixed $project): self
    {
        return $this->with('project', $project);
    }

    /**
     * The builder with the started at set.
     *
     * @param  Option<int>|int  $startedAt
     * @return self
     */
    public function startedAt(mixed $startedAt): self
    {
        return $this->with('startedAt', $startedAt);
    }

    /**
     * The LocalProjectStartData of the values set; refused while a required value is missing.
     *
     * @return LocalProjectStartData
     *
     * @throws BuildIncomplete
     */
    public function build(): LocalProjectStartData
    {
        return $this->built(LocalProjectStartData::class, self::REQUIRED);
    }
}
