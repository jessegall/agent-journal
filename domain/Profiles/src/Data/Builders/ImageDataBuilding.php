<?php

declare(strict_types=1);

namespace Domain\Profiles\Data\Builders;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Exceptions\BuildIncomplete;
use App\Engine\Data\ValueBuilding;
use App\Engine\Options\Option;
use App\Http\Data\PageActionSetData;
use App\Http\Data\ReaderStateData;
use Domain\Profiles\Data\ImageData;
use Domain\Profiles\Data\ImageStepsData;
use Domain\Toolkits\Data\ImageRepairData;
use Spatie\LaravelData\Optional;

/**
 * Builds a ImageData one value at a time; written by data-builder, do not edit by hand.
 */
#[Generated('data-builder')]
final class ImageDataBuilding extends ValueBuilding
{
    /**
     * The values the class cannot be built without.
     */
    private const array REQUIRED = [
        'profileId',
        'name',
        'state',
        'runningLine',
        'steps',
        'repair',
        'blocks',
        'baseLine',
        'baseCommands',
        'saves',
        'version',
        'saveHref',
        'arrangeHref',
        'actions',
    ];

    /**
     * The builder with the profile id set.
     *
     * @param  string  $profileId
     * @return self
     */
    public function profileId(string $profileId): self
    {
        return $this->with('profileId', $profileId);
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
     * The builder with the running line set.
     *
     * @param  string  $runningLine
     * @return self
     */
    public function runningLine(string $runningLine): self
    {
        return $this->with('runningLine', $runningLine);
    }

    /**
     * The builder with the steps set.
     *
     * @param  (ImageStepsData | Optional)  $steps
     * @return self
     */
    public function steps(ImageStepsData|Optional $steps): self
    {
        return $this->with('steps', $steps);
    }

    /**
     * The builder with the repair set.
     *
     * @param  (ImageRepairData | Optional)  $repair
     * @return self
     */
    public function repair(ImageRepairData|Optional $repair): self
    {
        return $this->with('repair', $repair);
    }

    /**
     * The builder with the blocks set.
     *
     * @param  array<mixed>  $blocks
     * @return self
     */
    public function blocks(array $blocks): self
    {
        return $this->with('blocks', $blocks);
    }

    /**
     * The builder with the base line set.
     *
     * @param  string  $baseLine
     * @return self
     */
    public function baseLine(string $baseLine): self
    {
        return $this->with('baseLine', $baseLine);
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
     * The builder with the saves set.
     *
     * @param  array<mixed>  $saves
     * @return self
     */
    public function saves(array $saves): self
    {
        return $this->with('saves', $saves);
    }

    /**
     * The builder with the version set.
     *
     * @param  int  $version
     * @return self
     */
    public function version(int $version): self
    {
        return $this->with('version', $version);
    }

    /**
     * The builder with the save href set.
     *
     * @param  string  $saveHref
     * @return self
     */
    public function saveHref(string $saveHref): self
    {
        return $this->with('saveHref', $saveHref);
    }

    /**
     * The builder with the arrange href set.
     *
     * @param  string  $arrangeHref
     * @return self
     */
    public function arrangeHref(string $arrangeHref): self
    {
        return $this->with('arrangeHref', $arrangeHref);
    }

    /**
     * The builder with the actions set.
     *
     * @param  PageActionSetData  $actions
     * @return self
     */
    public function actions(PageActionSetData $actions): self
    {
        return $this->with('actions', $actions);
    }

    /**
     * The builder with the status line set.
     *
     * @param  Option<string>|string  $statusLine
     * @return self
     */
    public function statusLine(mixed $statusLine): self
    {
        return $this->with('statusLine', $statusLine);
    }

    /**
     * The ImageData of the values set; refused while a required value is missing.
     *
     * @return ImageData
     *
     * @throws BuildIncomplete
     */
    public function build(): ImageData
    {
        return $this->built(ImageData::class, self::REQUIRED);
    }
}
