<?php

declare(strict_types=1);

namespace App\Drivers\Codex;

use App\Engine\Drivers\Contracts\DriverModel;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Settings\Contracts\Settings;
use App\Engine\Settings\Enums\SettingGroup;
use App\Engine\Settings\Enums\SettingType;
use App\Engine\Settings\SettingDeclaration;
use Illuminate\Support\Str;
use Override;

/**
 * A model by the name Codex itself has of it, such as gpt-6.2-sol: its family, the version of that and how many tokens its
 * context holds.
 */
final readonly class ListedModel implements DriverModel
{
    /**
     * A name with a version and a family. Any other, such as that of a trial, is no model to choose.
     */
    private const string NAME = '/^(gpt-(\d+(?:\.\d+)*)-([a-z]+))(?::(\d*))?$/';

    /**
     * @param  string  $name
     * @param  string  $version
     * @param  string  $family
     * @param  Option<int>  $contextWindow  none for a name that came without it
     */
    private function __construct(
        private string $name,
        public string $version,
        public string $family,
        public Option $contextWindow = new None(),
    ) {}

    /**
     * The model of the name, which may have the size of its context after it, such as gpt-6.2-sol:500000; none for a name
     * without a version and a family.
     *
     * @param  string  $name
     * @return Option<self>
     */
    public static function named(string $name): Option
    {
        if (preg_match(self::NAME, $name, $matched) !== 1) {
            return new None();
        }

        $contextWindow = Option::fromArraysValue($matched, 4)->filter(is_numeric(...))->map(intval(...));

        return new Some(new self($matched[1], $matched[2], $matched[3], $contextWindow));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return $this->name;
    }

    /**
     * The model's family with its version, such as Sol 6.2.
     */
    #[Override]
    public function label(): string
    {
        return Str::ucfirst($this->family).' '.$this->version;
    }

    /**
     * That of its family; 1, which never asks, for a family the journal does not know.
     */
    #[Override]
    public function level(Settings $settings): int
    {
        return $this->familyModel()
            ->map(static fn (Model $model): int => $model->level($settings))
            ->getOrElse(1);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function levelSetting(): SettingDeclaration
    {
        return $this->familyModel()
            ->map(static fn (Model $model): SettingDeclaration => $model->levelSetting())
            ->getOrElse(new SettingDeclaration(
                "models.codex.{$this->family}.level",
                $this->label(),
                __('core.engine.drivers.model_level.description'),
                SettingGroup::Domain,
                SettingType::Number,
                default: 1,
            ));
    }

    /**
     * That of its family; any work for a family the journal does not know, so nothing is left out by accident.
     */
    #[Override]
    public function reach(Settings $settings): int
    {
        return $this->familyModel()
            ->map(static fn (Model $model): int => $model->reach($settings))
            ->getOrElse(SettingDeclaration::LEVELS[1]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function reachSetting(): SettingDeclaration
    {
        return $this->familyModel()
            ->map(static fn (Model $model): SettingDeclaration => $model->reachSetting())
            ->getOrElse(new SettingDeclaration(
                "models.codex.{$this->family}.reach",
                $this->label(),
                __('core.engine.drivers.model_reach.description'),
                SettingGroup::Domain,
                SettingType::Number,
                default: SettingDeclaration::LEVELS[1],
            ));
    }

    /**
     * The model the journal ships of the same family.
     *
     * @return Option<Model>
     */
    private function familyModel(): Option
    {
        $family = Str::ucfirst($this->family);

        return Option::fromValue(
            array_find(Model::cases(), static fn (Model $model): bool => $model->name === $family),
        );
    }

    /**
     * Whether it is a later version than the model.
     */
    public function isNewerThan(self $model): bool
    {
        return version_compare($this->version, $model->version, '>');
    }
}
