<?php

declare(strict_types=1);

namespace Domain\Automation\Data\Builders;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Exceptions\BuildIncomplete;
use App\Engine\Data\ValueBuilding;
use App\Engine\Options\Option;
use App\Enums\Icon;
use Domain\Automation\Data\AutomationExampleData;
use Domain\Automation\Enums\ExampleTab;
use Domain\Automation\Enums\ExampleTone;

/**
 * Builds a AutomationExampleData one value at a time; written by data-builder, do not edit by hand.
 */
#[Generated('data-builder')]
final class AutomationExampleDataBuilding extends ValueBuilding
{
    /**
     * The values the class cannot be built without.
     */
    private const array REQUIRED = [
        'key',
        'icon',
        'tone',
        'name',
        'line',
        'whenIcon',
        'when',
        'actionIcon',
        'action',
        'serviceIcon',
    ];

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
     * The builder with the tone set.
     *
     * @param  ExampleTone  $tone
     * @return self
     */
    public function tone(ExampleTone $tone): self
    {
        return $this->with('tone', $tone);
    }

    /**
     * The builder with the tabs set.
     *
     * @param  list<ExampleTab>  $tabs
     * @return self
     */
    public function tabs(array $tabs): self
    {
        return $this->with('tabs', $tabs);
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
     * The builder with the line set.
     *
     * @param  string  $line
     * @return self
     */
    public function line(string $line): self
    {
        return $this->with('line', $line);
    }

    /**
     * The builder with the when icon set.
     *
     * @param  Icon  $whenIcon
     * @return self
     */
    public function whenIcon(Icon $whenIcon): self
    {
        return $this->with('whenIcon', $whenIcon);
    }

    /**
     * The builder with the when set.
     *
     * @param  string  $when
     * @return self
     */
    public function when(string $when): self
    {
        return $this->with('when', $when);
    }

    /**
     * The builder with the action icon set.
     *
     * @param  Icon  $actionIcon
     * @return self
     */
    public function actionIcon(Icon $actionIcon): self
    {
        return $this->with('actionIcon', $actionIcon);
    }

    /**
     * The builder with the action set.
     *
     * @param  string  $action
     * @return self
     */
    public function action(string $action): self
    {
        return $this->with('action', $action);
    }

    /**
     * The builder with the service set.
     *
     * @param  Option<string>|string  $service
     * @return self
     */
    public function service(mixed $service): self
    {
        return $this->with('service', $service);
    }

    /**
     * The builder with the service icon set.
     *
     * @param  Icon  $serviceIcon
     * @return self
     */
    public function serviceIcon(Icon $serviceIcon): self
    {
        return $this->with('serviceIcon', $serviceIcon);
    }

    /**
     * The AutomationExampleData of the values set; refused while a required value is missing.
     *
     * @return AutomationExampleData
     *
     * @throws BuildIncomplete
     */
    public function build(): AutomationExampleData
    {
        return $this->built(AutomationExampleData::class, self::REQUIRED);
    }
}
