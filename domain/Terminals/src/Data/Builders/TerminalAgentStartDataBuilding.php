<?php

declare(strict_types=1);

namespace Domain\Terminals\Data\Builders;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Exceptions\BuildIncomplete;
use App\Engine\Data\ValueBuilding;
use App\Engine\Options\Option;
use Domain\Terminals\Data\TerminalAgentStartData;

/**
 * Builds a TerminalAgentStartData one value at a time; written by data-builder, do not edit by hand.
 */
#[Generated('data-builder')]
final class TerminalAgentStartDataBuilding extends ValueBuilding
{
    /**
     * The values the class cannot be built without.
     */
    private const array REQUIRED = ['session', 'token', 'driver', 'driverLabel', 'model', 'effort', 'previousRun'];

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
     * @param  Option<string>|string  $skipFlag
     * @return self
     */
    public function skipFlag(mixed $skipFlag): self
    {
        return $this->with('skipFlag', $skipFlag);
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
     * The builder with the start branch set.
     *
     * @param  Option<string>|string  $startBranch
     * @return self
     */
    public function startBranch(mixed $startBranch): self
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
     * The builder with the extra files set.
     *
     * @param  Option<string>|string  $extraFiles
     * @return self
     */
    public function extraFiles(mixed $extraFiles): self
    {
        return $this->with('extraFiles', $extraFiles);
    }

    /**
     * The builder with the other models set.
     *
     * @param  Option<string>|string  $otherModels
     * @return self
     */
    public function otherModels(mixed $otherModels): self
    {
        return $this->with('otherModels', $otherModels);
    }

    /**
     * The builder with the start commit set.
     *
     * @param  Option<string>|string  $startCommit
     * @return self
     */
    public function startCommit(mixed $startCommit): self
    {
        return $this->with('startCommit', $startCommit);
    }

    /**
     * The TerminalAgentStartData of the values set; refused while a required value is missing.
     *
     * @return TerminalAgentStartData
     *
     * @throws BuildIncomplete
     */
    public function build(): TerminalAgentStartData
    {
        return $this->built(TerminalAgentStartData::class, self::REQUIRED);
    }
}
