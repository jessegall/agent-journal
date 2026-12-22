<?php

declare(strict_types=1);

namespace Domain\Toolkits\Dto\Builders;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Exceptions\BuildIncomplete;
use App\Engine\Data\ValueBuilding;
use Carbon\CarbonImmutable;
use Domain\Toolkits\Data\FrozenEntryData;
use Domain\Toolkits\Dto\AvailableProgram;
use Domain\Toolkits\Dto\BuildWork;

/**
 * Builds a BuildWork one value at a time; written by data-builder, do not edit by hand.
 */
#[Generated('data-builder')]
final class BuildWorkBuilding extends ValueBuilding
{
    /**
     * The values the class cannot be built without.
     */
    private const array REQUIRED = [
        'buildId',
        'number',
        'secret',
        'release',
        'provider',
        'platform',
        'steps',
        'lineSteps',
        'exports',
        'programs',
        'baseCommands',
        'deadline',
    ];

    /**
     * The builder with the build id set.
     *
     * @param  string  $buildId
     * @return self
     */
    public function buildId(string $buildId): self
    {
        return $this->with('buildId', $buildId);
    }

    /**
     * The builder with the number set.
     *
     * @param  int  $number
     * @return self
     */
    public function number(int $number): self
    {
        return $this->with('number', $number);
    }

    /**
     * The builder with the secret set.
     *
     * @param  string  $secret
     * @return self
     */
    public function secret(string $secret): self
    {
        return $this->with('secret', $secret);
    }

    /**
     * The builder with the release set.
     *
     * @param  string  $release
     * @return self
     */
    public function release(string $release): self
    {
        return $this->with('release', $release);
    }

    /**
     * The builder with the provider set.
     *
     * @param  string  $provider
     * @return self
     */
    public function provider(string $provider): self
    {
        return $this->with('provider', $provider);
    }

    /**
     * The builder with the platform set.
     *
     * @param  string  $platform
     * @return self
     */
    public function platform(string $platform): self
    {
        return $this->with('platform', $platform);
    }

    /**
     * The builder with the steps set.
     *
     * @param  list<FrozenEntryData>  $steps
     * @return self
     */
    public function steps(array $steps): self
    {
        return $this->with('steps', $steps);
    }

    /**
     * The builder with the line steps set.
     *
     * @param  list<FrozenEntryData>  $lineSteps
     * @return self
     */
    public function lineSteps(array $lineSteps): self
    {
        return $this->with('lineSteps', $lineSteps);
    }

    /**
     * The builder with the exports set.
     *
     * @param  array<string, string>  $exports
     * @return self
     */
    public function exports(array $exports): self
    {
        return $this->with('exports', $exports);
    }

    /**
     * The builder with the programs set.
     *
     * @param  list<AvailableProgram>  $programs
     * @return self
     */
    public function programs(array $programs): self
    {
        return $this->with('programs', $programs);
    }

    /**
     * The builder with the base commands set.
     *
     * @param  list<string>  $baseCommands
     * @return self
     */
    public function baseCommands(array $baseCommands): self
    {
        return $this->with('baseCommands', $baseCommands);
    }

    /**
     * The builder with the deadline set.
     *
     * @param  CarbonImmutable  $deadline
     * @return self
     */
    public function deadline(CarbonImmutable $deadline): self
    {
        return $this->with('deadline', $deadline);
    }

    /**
     * The BuildWork of the values set; refused while a required value is missing.
     *
     * @return BuildWork
     *
     * @throws BuildIncomplete
     */
    public function build(): BuildWork
    {
        return $this->built(BuildWork::class, self::REQUIRED);
    }
}
