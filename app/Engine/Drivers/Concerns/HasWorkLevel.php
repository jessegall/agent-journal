<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Concerns;

use App\Engine\Options\Some;
use App\Engine\Settings\Contracts\Settings;
use App\Engine\Settings\Enums\SettingGroup;
use App\Engine\Settings\Enums\SettingType;
use App\Engine\Settings\SettingDeclaration;
use Illuminate\Support\Str;
use Override;

/**
 * The level and the reach of work of a model that is an enum case, with their settings.
 */
trait HasWorkLevel
{
    /**
     * The key of the provider the model is of.
     */
    abstract private function providerKey(): string;

    /**
     * The level the journal gives the model until a user chooses another.
     */
    abstract private function shippedLevel(): int;

    /**
     * The reach the journal gives the model until a user chooses another.
     */
    abstract private function shippedReach(): int;

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function level(Settings $settings): int
    {
        return $settings->numberOf($this->keyOf('level'));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function levelSetting(): SettingDeclaration
    {
        return new SettingDeclaration(
            $this->keyOf('level'),
            $this->label(),
            __('core.engine.drivers.model_level.description'),
            SettingGroup::Domain,
            SettingType::Number,
            default: $this->shippedLevel(),
            isForUsers: true,
            range: new Some(SettingDeclaration::LEVELS),
            notAbove: new Some($this->keyOf('reach')),
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function reach(Settings $settings): int
    {
        return max($settings->numberOf($this->keyOf('reach')), $this->level($settings));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function reachSetting(): SettingDeclaration
    {
        return new SettingDeclaration(
            $this->keyOf('reach'),
            $this->label(),
            __('core.engine.drivers.model_reach.description'),
            SettingGroup::Domain,
            SettingType::Number,
            default: $this->shippedReach(),
            isForUsers: true,
            range: new Some(SettingDeclaration::LEVELS),
            notBelow: new Some($this->keyOf('level')),
        );
    }

    /**
     * The key of one of the model's settings.
     */
    private function keyOf(string $name): string
    {
        $model = Str::lower($this->name);

        return "models.{$this->providerKey()}.{$model}.{$name}";
    }
}
