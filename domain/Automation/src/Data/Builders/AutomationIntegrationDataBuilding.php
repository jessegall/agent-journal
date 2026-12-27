<?php

declare(strict_types=1);

namespace Domain\Automation\Data\Builders;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Exceptions\BuildIncomplete;
use App\Engine\Data\ValueBuilding;
use App\Engine\Options\Option;
use App\Enums\Icon;
use App\Http\Data\PageActionData;
use Domain\Automation\Data\AutomationIntegrationData;
use Domain\Automation\Enums\ChangePermission;
use Domain\Automation\Enums\ServiceState;

/**
 * Builds a AutomationIntegrationData one value at a time; written by data-builder, do not edit by hand.
 */
#[Generated('data-builder')]
final class AutomationIntegrationDataBuilding extends ValueBuilding
{
    /**
     * The values the class cannot be built without.
     */
    private const array REQUIRED = ['key', 'reference', 'name', 'icon', 'state', 'stateLabel', 'changes', 'href'];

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
     * The builder with the reference set.
     *
     * @param  string  $reference
     * @return self
     */
    public function reference(string $reference): self
    {
        return $this->with('reference', $reference);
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
     * The builder with the state set.
     *
     * @param  ServiceState  $state
     * @return self
     */
    public function state(ServiceState $state): self
    {
        return $this->with('state', $state);
    }

    /**
     * The builder with the state label set.
     *
     * @param  string  $stateLabel
     * @return self
     */
    public function stateLabel(string $stateLabel): self
    {
        return $this->with('stateLabel', $stateLabel);
    }

    /**
     * The builder with the has changes set.
     *
     * @param  bool  $hasChanges
     * @return self
     */
    public function hasChanges(bool $hasChanges): self
    {
        return $this->with('hasChanges', $hasChanges);
    }

    /**
     * The builder with the changes set.
     *
     * @param  ChangePermission  $changes
     * @return self
     */
    public function changes(ChangePermission $changes): self
    {
        return $this->with('changes', $changes);
    }

    /**
     * The builder with the can manage set.
     *
     * @param  bool  $canManage
     * @return self
     */
    public function canManage(bool $canManage): self
    {
        return $this->with('canManage', $canManage);
    }

    /**
     * The builder with the href set.
     *
     * @param  string  $href
     * @return self
     */
    public function href(string $href): self
    {
        return $this->with('href', $href);
    }

    /**
     * The builder with the action set.
     *
     * @param  Option<PageActionData>|PageActionData  $action
     * @return self
     */
    public function action(mixed $action): self
    {
        return $this->with('action', $action);
    }

    /**
     * The builder with the image set.
     *
     * @param  Option<string>|string  $image
     * @return self
     */
    public function image(mixed $image): self
    {
        return $this->with('image', $image);
    }

    /**
     * The AutomationIntegrationData of the values set; refused while a required value is missing.
     *
     * @return AutomationIntegrationData
     *
     * @throws BuildIncomplete
     */
    public function build(): AutomationIntegrationData
    {
        return $this->built(AutomationIntegrationData::class, self::REQUIRED);
    }
}
