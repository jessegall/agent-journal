<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Concerns;

use App\Engine\Settings\Contracts\Settings;
use App\Engine\Settings\Enums\SettingGroup;
use App\Engine\Settings\Enums\SettingType;
use App\Engine\Settings\SettingDeclaration;
use App\Engine\Options\Some;
use Illuminate\Support\Str;
use Override;

/**
 * The level of work of a model that is an enum case, with its setting.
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
     * {@inheritDoc}
     */
    #[Override]
    public function level(Settings $settings): int
    {
        return $settings->numberOf($this->levelKey());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function levelSetting(): SettingDeclaration
    {
        return new SettingDeclaration(
            $this->levelKey(),
            $this->label(),
            __('core.engine.drivers.model_level.description'),
            SettingGroup::Domain,
            SettingType::Number,
            default: $this->shippedLevel(),
            isForUsers: true,
            range: new Some(SettingDeclaration::LEVELS),
        );
    }

    /**
     * The key of the model's level setting.
     */
    private function levelKey(): string
    {
        $model = Str::lower($this->name);

        return "models.{$this->providerKey()}.{$model}.level";
    }
}
