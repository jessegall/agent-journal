<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Data\Builders;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Exceptions\BuildIncomplete;
use App\Engine\Data\ValueBuilding;
use Domain\Core\Agents\Data\AddAccountDialogData;

/**
 * Builds a AddAccountDialogData one value at a time; written by data-builder, do not edit by hand.
 */
#[Generated('data-builder')]
final class AddAccountDialogDataBuilding extends ValueBuilding
{
    /**
     * The values the class cannot be built without.
     */
    private const array REQUIRED = [
        'dialog',
        'title',
        'providers',
        'providerLabel',
        'methodLabel',
        'chooseHint',
        'nameLabel',
        'nameHint',
        'continueLabel',
        'backLabel',
        'connectLabel',
        'connectedTitle',
        'doneLabel',
        'url',
        'loginUrl',
        'startingText',
        'openLinkLabel',
        'deviceCodeText',
        'codeLabel',
        'codeHint',
        'sendCodeLabel',
        'waitingText',
        'failedTitle',
        'tryAgainLabel',
    ];

    /**
     * The builder with the dialog set.
     */
    public function dialog(string $dialog): self
    {
        return $this->with('dialog', $dialog);
    }

    /**
     * The builder with the title set.
     */
    public function title(string $title): self
    {
        return $this->with('title', $title);
    }

    /**
     * The builder with the providers set.
     *
     * @param  array<mixed>  $providers
     * @return self
     */
    public function providers(array $providers): self
    {
        return $this->with('providers', $providers);
    }

    /**
     * The builder with the provider label set.
     */
    public function providerLabel(string $providerLabel): self
    {
        return $this->with('providerLabel', $providerLabel);
    }

    /**
     * The builder with the method label set.
     */
    public function methodLabel(string $methodLabel): self
    {
        return $this->with('methodLabel', $methodLabel);
    }

    /**
     * The builder with the choose hint set.
     */
    public function chooseHint(string $chooseHint): self
    {
        return $this->with('chooseHint', $chooseHint);
    }

    /**
     * The builder with the name label set.
     */
    public function nameLabel(string $nameLabel): self
    {
        return $this->with('nameLabel', $nameLabel);
    }

    /**
     * The builder with the name hint set.
     */
    public function nameHint(string $nameHint): self
    {
        return $this->with('nameHint', $nameHint);
    }

    /**
     * The builder with the continue label set.
     */
    public function continueLabel(string $continueLabel): self
    {
        return $this->with('continueLabel', $continueLabel);
    }

    /**
     * The builder with the back label set.
     */
    public function backLabel(string $backLabel): self
    {
        return $this->with('backLabel', $backLabel);
    }

    /**
     * The builder with the connect label set.
     */
    public function connectLabel(string $connectLabel): self
    {
        return $this->with('connectLabel', $connectLabel);
    }

    /**
     * The builder with the connected title set.
     */
    public function connectedTitle(string $connectedTitle): self
    {
        return $this->with('connectedTitle', $connectedTitle);
    }

    /**
     * The builder with the done label set.
     */
    public function doneLabel(string $doneLabel): self
    {
        return $this->with('doneLabel', $doneLabel);
    }

    /**
     * The builder with the url set.
     */
    public function url(string $url): self
    {
        return $this->with('url', $url);
    }

    /**
     * The builder with the login url set.
     */
    public function loginUrl(string $loginUrl): self
    {
        return $this->with('loginUrl', $loginUrl);
    }

    /**
     * The builder with the starting text set.
     */
    public function startingText(string $startingText): self
    {
        return $this->with('startingText', $startingText);
    }

    /**
     * The builder with the open link label set.
     */
    public function openLinkLabel(string $openLinkLabel): self
    {
        return $this->with('openLinkLabel', $openLinkLabel);
    }

    /**
     * The builder with the device code text set.
     */
    public function deviceCodeText(string $deviceCodeText): self
    {
        return $this->with('deviceCodeText', $deviceCodeText);
    }

    /**
     * The builder with the code label set.
     */
    public function codeLabel(string $codeLabel): self
    {
        return $this->with('codeLabel', $codeLabel);
    }

    /**
     * The builder with the code hint set.
     */
    public function codeHint(string $codeHint): self
    {
        return $this->with('codeHint', $codeHint);
    }

    /**
     * The builder with the send code label set.
     */
    public function sendCodeLabel(string $sendCodeLabel): self
    {
        return $this->with('sendCodeLabel', $sendCodeLabel);
    }

    /**
     * The builder with the waiting text set.
     */
    public function waitingText(string $waitingText): self
    {
        return $this->with('waitingText', $waitingText);
    }

    /**
     * The builder with the failed title set.
     */
    public function failedTitle(string $failedTitle): self
    {
        return $this->with('failedTitle', $failedTitle);
    }

    /**
     * The builder with the try again label set.
     */
    public function tryAgainLabel(string $tryAgainLabel): self
    {
        return $this->with('tryAgainLabel', $tryAgainLabel);
    }

    /**
     * The AddAccountDialogData of the values set; refused while a required value is missing.
     *
     * @return AddAccountDialogData
     *
     * @throws BuildIncomplete
     */
    public function build(): AddAccountDialogData
    {
        return $this->built(AddAccountDialogData::class, self::REQUIRED);
    }
}
