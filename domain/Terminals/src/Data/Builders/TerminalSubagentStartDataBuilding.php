<?php

declare(strict_types=1);

namespace Domain\Terminals\Data\Builders;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Exceptions\BuildIncomplete;
use App\Engine\Data\ValueBuilding;
use App\Engine\Options\Option;
use Domain\Terminals\Data\TerminalSubagentStartData;

/**
 * Builds a TerminalSubagentStartData one value at a time; written by data-builder, do not edit by hand.
 */
#[Generated('data-builder')]
final class TerminalSubagentStartDataBuilding extends ValueBuilding
{
    /**
     * The values the class cannot be built without.
     */
    private const array REQUIRED = [
        'session',
        'token',
        'driver',
        'driverLabel',
        'model',
        'effort',
        'skipFlag',
        'branch',
        'startBranch',
        'previousRun',
    ];

    /**
     * The builder with the session set.
     *
     * @param  string  $session
     * @return self
     */
    public function session(string $session): self
    {
        return $this->with('session', $session);
    }

    /**
     * The builder with the token set.
     *
     * @param  string  $token
     * @return self
     */
    public function token(string $token): self
    {
        return $this->with('token', $token);
    }

    /**
     * The builder with the driver set.
     *
     * @param  string  $driver
     * @return self
     */
    public function driver(string $driver): self
    {
        return $this->with('driver', $driver);
    }

    /**
     * The builder with the driver label set.
     *
     * @param  string  $driverLabel
     * @return self
     */
    public function driverLabel(string $driverLabel): self
    {
        return $this->with('driverLabel', $driverLabel);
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
     * The builder with the effort set.
     *
     * @param  string  $effort
     * @return self
     */
    public function effort(string $effort): self
    {
        return $this->with('effort', $effort);
    }

    /**
     * The builder with the skip flag set.
     *
     * @param  string  $skipFlag
     * @return self
     */
    public function skipFlag(string $skipFlag): self
    {
        return $this->with('skipFlag', $skipFlag);
    }

    /**
     * The builder with the branch set.
     *
     * @param  string  $branch
     * @return self
     */
    public function branch(string $branch): self
    {
        return $this->with('branch', $branch);
    }

    /**
     * The builder with the start branch set.
     *
     * @param  string  $startBranch
     * @return self
     */
    public function startBranch(string $startBranch): self
    {
        return $this->with('startBranch', $startBranch);
    }

    /**
     * The builder with the previous run set.
     *
     * @param  string  $previousRun
     * @return self
     */
    public function previousRun(string $previousRun): self
    {
        return $this->with('previousRun', $previousRun);
    }

    /**
     * The builder with the login key set.
     *
     * @param  Option<string>|string  $loginKey
     * @return self
     */
    public function loginKey(mixed $loginKey): self
    {
        return $this->with('loginKey', $loginKey);
    }

    /**
     * The builder with the web flag set.
     *
     * @param  Option<string>|string  $webFlag
     * @return self
     */
    public function webFlag(mixed $webFlag): self
    {
        return $this->with('webFlag', $webFlag);
    }

    /**
     * The TerminalSubagentStartData of the values set; refused while a required value is missing.
     *
     * @return TerminalSubagentStartData
     *
     * @throws BuildIncomplete
     */
    public function build(): TerminalSubagentStartData
    {
        return $this->built(TerminalSubagentStartData::class, self::REQUIRED);
    }
}
