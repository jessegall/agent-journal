<?php

declare(strict_types=1);

namespace Domain\Terminals\Dto\Builders;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Exceptions\BuildIncomplete;
use App\Engine\Data\ValueBuilding;
use App\Engine\Options\Option;
use Domain\Terminals\Dto\StartSelection;

/**
 * Builds a StartSelection one value at a time; written by data-builder, do not edit by hand.
 */
#[Generated('data-builder')]
final class StartSelectionBuilding extends ValueBuilding
{
    /**
     * The values the class cannot be built without.
     */
    private const array REQUIRED = [];

    /**
     * The builder with the tab choices set.
     *
     * @param  array<string, string>  $tabChoices
     * @return self
     */
    public function tabChoices(array $tabChoices): self
    {
        return $this->with('tabChoices', $tabChoices);
    }

    /**
     * The builder with the can type set.
     *
     * @param  bool  $canType
     * @return self
     */
    public function canType(bool $canType): self
    {
        return $this->with('canType', $canType);
    }

    /**
     * The builder with the folder set.
     *
     * @param  string  $folder
     * @return self
     */
    public function folder(string $folder): self
    {
        return $this->with('folder', $folder);
    }

    /**
     * The builder with the is git repository set.
     *
     * @param  bool  $isGitRepository
     * @return self
     */
    public function isGitRepository(bool $isGitRepository): self
    {
        return $this->with('isGitRepository', $isGitRepository);
    }

    /**
     * The builder with the wake set.
     *
     * @param  Option<string>|string  $wake
     * @return self
     */
    public function wake(mixed $wake): self
    {
        return $this->with('wake', $wake);
    }

    /**
     * The builder with the skip set.
     *
     * @param  Option<string>|string  $skip
     * @return self
     */
    public function skip(mixed $skip): self
    {
        return $this->with('skip', $skip);
    }

    /**
     * The builder with the name set.
     *
     * @param  Option<string>|string  $name
     * @return self
     */
    public function name(mixed $name): self
    {
        return $this->with('name', $name);
    }

    /**
     * The builder with the driver set.
     *
     * @param  Option<string>|string  $driver
     * @return self
     */
    public function driver(mixed $driver): self
    {
        return $this->with('driver', $driver);
    }

    /**
     * The builder with the account set.
     *
     * @param  Option<string>|string  $account
     * @return self
     */
    public function account(mixed $account): self
    {
        return $this->with('account', $account);
    }

    /**
     * The builder with the model set.
     *
     * @param  Option<string>|string  $model
     * @return self
     */
    public function model(mixed $model): self
    {
        return $this->with('model', $model);
    }

    /**
     * The builder with the effort set.
     *
     * @param  Option<string>|string  $effort
     * @return self
     */
    public function effort(mixed $effort): self
    {
        return $this->with('effort', $effort);
    }

    /**
     * The builder with the installed set.
     *
     * @param  Option<string>|string  $installed
     * @return self
     */
    public function installed(mixed $installed): self
    {
        return $this->with('installed', $installed);
    }

    /**
     * The StartSelection of the values set; refused while a required value is missing.
     *
     * @return StartSelection
     *
     * @throws BuildIncomplete
     */
    public function build(): StartSelection
    {
        return $this->built(StartSelection::class, self::REQUIRED);
    }
}
