<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Data\Builders;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Exceptions\BuildIncomplete;
use App\Engine\Data\ValueBuilding;
use App\Engine\Options\Option;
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
        'title',
        'providerLabel',
        'continueLabel',
        'backLabel',
        'connectedTitle',
        'nameLabel',
        'doneLabel',
        'loginUrl',
        'startingText',
        'preparingText',
        'dockerAwayText',
        'openingText',
        'signInStepTitle',
        'signInStepLine',
        'openLinkLabel',
        'codeStepTitle',
        'deviceCodeText',
        'devicePageText',
        'codeLabel',
        'codeHint',
        'sendCodeLabel',
        'waitingText',
        'connectingText',
        'failedTitle',
        'tryAgainLabel',
    ];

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
     *
     * @param  string  $providerLabel
     * @return self
     */
    public function providerLabel(string $providerLabel): self
    {
        return $this->with('providerLabel', $providerLabel);
    }

    /**
     * The builder with the continue label set.
     *
     * @param  string  $continueLabel
     * @return self
     */
    public function continueLabel(string $continueLabel): self
    {
        return $this->with('continueLabel', $continueLabel);
    }

    /**
     * The builder with the back label set.
     *
     * @param  string  $backLabel
     * @return self
     */
    public function backLabel(string $backLabel): self
    {
        return $this->with('backLabel', $backLabel);
    }

    /**
     * The builder with the connected title set.
     *
     * @param  string  $connectedTitle
     * @return self
     */
    public function connectedTitle(string $connectedTitle): self
    {
        return $this->with('connectedTitle', $connectedTitle);
    }

    /**
     * The builder with the name label set.
     *
     * @param  string  $nameLabel
     * @return self
     */
    public function nameLabel(string $nameLabel): self
    {
        return $this->with('nameLabel', $nameLabel);
    }

    /**
     * The builder with the done label set.
     *
     * @param  string  $doneLabel
     * @return self
     */
    public function doneLabel(string $doneLabel): self
    {
        return $this->with('doneLabel', $doneLabel);
    }

    /**
     * The builder with the login url set.
     *
     * @param  string  $loginUrl
     * @return self
     */
    public function loginUrl(string $loginUrl): self
    {
        return $this->with('loginUrl', $loginUrl);
    }

    /**
     * The builder with the starting text set.
     *
     * @param  string  $startingText
     * @return self
     */
    public function startingText(string $startingText): self
    {
        return $this->with('startingText', $startingText);
    }

    /**
     * The builder with the preparing text set.
     *
     * @param  string  $preparingText
     * @return self
     */
    public function preparingText(string $preparingText): self
    {
        return $this->with('preparingText', $preparingText);
    }

    /**
     * The builder with the docker away text set.
     *
     * @param  string  $dockerAwayText
     * @return self
     */
    public function dockerAwayText(string $dockerAwayText): self
    {
        return $this->with('dockerAwayText', $dockerAwayText);
    }

    /**
     * The builder with the opening text set.
     *
     * @param  string  $openingText
     * @return self
     */
    public function openingText(string $openingText): self
    {
        return $this->with('openingText', $openingText);
    }

    /**
     * The builder with the sign in step title set.
     *
     * @param  string  $signInStepTitle
     * @return self
     */
    public function signInStepTitle(string $signInStepTitle): self
    {
        return $this->with('signInStepTitle', $signInStepTitle);
    }

    /**
     * The builder with the sign in step line set.
     *
     * @param  string  $signInStepLine
     * @return self
     */
    public function signInStepLine(string $signInStepLine): self
    {
        return $this->with('signInStepLine', $signInStepLine);
    }

    /**
     * The builder with the open link label set.
     *
     * @param  string  $openLinkLabel
     * @return self
     */
    public function openLinkLabel(string $openLinkLabel): self
    {
        return $this->with('openLinkLabel', $openLinkLabel);
    }

    /**
     * The builder with the code step title set.
     *
     * @param  string  $codeStepTitle
     * @return self
     */
    public function codeStepTitle(string $codeStepTitle): self
    {
        return $this->with('codeStepTitle', $codeStepTitle);
    }

    /**
     * The builder with the device code text set.
     *
     * @param  string  $deviceCodeText
     * @return self
     */
    public function deviceCodeText(string $deviceCodeText): self
    {
        return $this->with('deviceCodeText', $deviceCodeText);
    }

    /**
     * The builder with the device page text set.
     *
     * @param  string  $devicePageText
     * @return self
     */
    public function devicePageText(string $devicePageText): self
    {
        return $this->with('devicePageText', $devicePageText);
    }

    /**
     * The builder with the code label set.
     *
     * @param  string  $codeLabel
     * @return self
     */
    public function codeLabel(string $codeLabel): self
    {
        return $this->with('codeLabel', $codeLabel);
    }

    /**
     * The builder with the code hint set.
     *
     * @param  string  $codeHint
     * @return self
     */
    public function codeHint(string $codeHint): self
    {
        return $this->with('codeHint', $codeHint);
    }

    /**
     * The builder with the send code label set.
     *
     * @param  string  $sendCodeLabel
     * @return self
     */
    public function sendCodeLabel(string $sendCodeLabel): self
    {
        return $this->with('sendCodeLabel', $sendCodeLabel);
    }

    /**
     * The builder with the waiting text set.
     *
     * @param  string  $waitingText
     * @return self
     */
    public function waitingText(string $waitingText): self
    {
        return $this->with('waitingText', $waitingText);
    }

    /**
     * The builder with the connecting text set.
     *
     * @param  string  $connectingText
     * @return self
     */
    public function connectingText(string $connectingText): self
    {
        return $this->with('connectingText', $connectingText);
    }

    /**
     * The builder with the failed title set.
     *
     * @param  string  $failedTitle
     * @return self
     */
    public function failedTitle(string $failedTitle): self
    {
        return $this->with('failedTitle', $failedTitle);
    }

    /**
     * The builder with the try again label set.
     *
     * @param  string  $tryAgainLabel
     * @return self
     */
    public function tryAgainLabel(string $tryAgainLabel): self
    {
        return $this->with('tryAgainLabel', $tryAgainLabel);
    }

    /**
     * The builder with the is renewal set.
     *
     * @param  bool  $isRenewal
     * @return self
     */
    public function isRenewal(bool $isRenewal): self
    {
        return $this->with('isRenewal', $isRenewal);
    }

    /**
     * The builder with the account id set.
     *
     * @param  Option<string>|string  $accountId
     * @return self
     */
    public function accountId(mixed $accountId): self
    {
        return $this->with('accountId', $accountId);
    }

    /**
     * The builder with the last failure set.
     *
     * @param  Option<string>|string  $lastFailure
     * @return self
     */
    public function lastFailure(mixed $lastFailure): self
    {
        return $this->with('lastFailure', $lastFailure);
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
