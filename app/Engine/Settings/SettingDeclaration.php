<?php

declare(strict_types=1);

namespace App\Engine\Settings;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Settings\Enums\SettingGroup;
use App\Engine\Settings\Enums\SettingType;

/**
 * A setting a domain reads: its key, its plain name, one line on what it does, the group it shows in, its type, its
 * default and the unit of its value.
 */
final readonly class SettingDeclaration
{
    /**
     * @param  string  $key
     * @param  string  $label
     * @param  string  $description
     * @param  SettingGroup  $group
     * @param  SettingType  $type
     * @param  string|int|bool|list<int>  $default
     * @param  Option<string>  $unit
     * @param  bool  $isForUsers
     */
    public function __construct(
        public string $key,
        public string $label,
        public string $description,
        public SettingGroup $group,
        public SettingType $type,
        public string|int|bool|array $default,
        public bool $isForUsers = false,
        public Option $unit = new None(),
    ) {}

    /**
     * A setting that holds a whole number in the unit, such as minutes.
     */
    public static function number(
        string $key,
        string $label,
        string $description,
        SettingGroup $group,
        int $default,
        string $unit,
    ): self {
        return new self(
            $key,
            $label,
            $description,
            $group,
            SettingType::Number,
            $default,
            unit: new Some($unit),
        );
    }

    /**
     * A setting that holds text in the unit, such as a list of percentages.
     */
    public static function text(
        string $key,
        string $label,
        string $description,
        SettingGroup $group,
        string $default,
        string $unit,
    ): self {
        return new self(
            $key,
            $label,
            $description,
            $group,
            SettingType::Text,
            $default,
            unit: new Some($unit),
        );
    }

    /**
     * A setting that holds a list of whole numbers in the unit, such as the percents of a context.
     *
     * @param  string  $key
     * @param  string  $label
     * @param  string  $description
     * @param  SettingGroup  $group
     * @param  list<int>  $default
     * @param  string  $unit
     * @return self
     */
    public static function list(
        string $key,
        string $label,
        string $description,
        SettingGroup $group,
        array $default,
        string $unit,
    ): self {
        return new self(
            $key,
            $label,
            $description,
            $group,
            SettingType::List,
            $default,
            unit: new Some($unit),
        );
    }

    /**
     * A setting that is on or off; only a user changes one that is for users.
     */
    public static function switch(
        string $key,
        string $label,
        string $description,
        SettingGroup $group,
        bool $default,
        bool $isForUsers,
    ): self {
        return new self(
            $key,
            $label,
            $description,
            $group,
            SettingType::Switch,
            $default,
            $isForUsers,
        );
    }

    /**
     * The default as the user reads it, such as 15 minutes, 50, 80, 90 % full or off.
     */
    public function defaultText(): string
    {
        if ($this->default === true) {
            return __('core.engine.settings.declaration.on');
        }

        if ($this->default === false) {
            return __('core.engine.settings.declaration.off');
        }

        $value = $this->defaultValueText();

        foreach ($this->unit as $unit) {
            return "{$value} {$unit}";
        }

        return $value;
    }

    /**
     * The default value as text, the items of a list with commas between them.
     */
    private function defaultValueText(): string
    {
        if (is_array($this->default)) {
            return implode(', ', $this->default);
        }

        return (string) $this->default;
    }
}
