<?php

declare(strict_types=1);

namespace Domain\Toolkits\Data\Builders;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Exceptions\BuildIncomplete;
use App\Engine\Data\ValueBuilding;
use App\Engine\Options\Option;
use App\Http\Data\ReaderStateData;
use Domain\Toolkits\Data\CustomToolData;
use Domain\Toolkits\Data\ImagePageData;
use Domain\Toolkits\Data\ImageTestData;

/**
 * Builds a ImagePageData one value at a time; written by data-builder, do not edit by hand.
 */
#[Generated('data-builder')]
final class ImagePageDataBuilding extends ValueBuilding
{
    /**
     * The values the class cannot be built without.
     */
    private const array REQUIRED = ['name', 'state', 'facts'];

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
     * The builder with the state set.
     *
     * @param  ReaderStateData  $state
     * @return self
     */
    public function state(ReaderStateData $state): self
    {
        return $this->with('state', $state);
    }

    /**
     * The builder with the facts set.
     *
     * @param  string  $facts
     * @return self
     */
    public function facts(string $facts): self
    {
        return $this->with('facts', $facts);
    }

    /**
     * The builder with the used by set.
     *
     * @param  list<string>  $usedBy
     * @return self
     */
    public function usedBy(array $usedBy): self
    {
        return $this->with('usedBy', $usedBy);
    }

    /**
     * The builder with the toolkit keys set.
     *
     * @param  list<string>  $toolkitKeys
     * @return self
     */
    public function toolkitKeys(array $toolkitKeys): self
    {
        return $this->with('toolkitKeys', $toolkitKeys);
    }

    /**
     * The builder with the changes set.
     *
     * @param  list<string>  $changes
     * @return self
     */
    public function changes(array $changes): self
    {
        return $this->with('changes', $changes);
    }

    /**
     * The builder with the built keys set.
     *
     * @param  list<string>  $builtKeys
     * @return self
     */
    public function builtKeys(array $builtKeys): self
    {
        return $this->with('builtKeys', $builtKeys);
    }

    /**
     * The builder with the can build set.
     *
     * @param  bool  $canBuild
     * @return self
     */
    public function canBuild(bool $canBuild): self
    {
        return $this->with('canBuild', $canBuild);
    }

    /**
     * The builder with the is building set.
     *
     * @param  bool  $isBuilding
     * @return self
     */
    public function isBuilding(bool $isBuilding): self
    {
        return $this->with('isBuilding', $isBuilding);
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
     * The builder with the retry href set.
     *
     * @param  Option<string>|string  $retryHref
     * @return self
     */
    public function retryHref(mixed $retryHref): self
    {
        return $this->with('retryHref', $retryHref);
    }

    /**
     * The builder with the failed tool set.
     *
     * @param  Option<CustomToolData>|CustomToolData  $failedTool
     * @return self
     */
    public function failedTool(mixed $failedTool): self
    {
        return $this->with('failedTool', $failedTool);
    }

    /**
     * The builder with the test set.
     *
     * @param  Option<ImageTestData>|ImageTestData  $test
     * @return self
     */
    public function test(mixed $test): self
    {
        return $this->with('test', $test);
    }

    /**
     * The ImagePageData of the values set; refused while a required value is missing.
     *
     * @return ImagePageData
     *
     * @throws BuildIncomplete
     */
    public function build(): ImagePageData
    {
        return $this->built(ImagePageData::class, self::REQUIRED);
    }
}
