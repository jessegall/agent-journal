<?php

declare(strict_types=1);

namespace App\Engine\Settings;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Settings\Data\SettingChoiceData;
use App\Engine\Settings\Enums\SettingGroup;
use App\Engine\Settings\Enums\SettingType;
use Closure;

/**
 * A setting a domain reads: its key, its plain name, one line on what it does, the group it shows in, its type, its
 * default and the unit of its value.
 */
final readonly class SettingDeclaration
{
    /**
     * The lowest and highest level of work.
     */
    public const array LEVELS = [1, 5];

    /**
     * @param  string  $key
     * @param  string  $label
     * @param  string  $description
     * @param  SettingGroup  $group
     * @param  SettingType  $type
     * @param  string|int|bool|list<int>  $default
     * @param  bool  $isForUsers
     * @param  Closure(): list<SettingChoiceData>  $choices  the values it can be given, read when they are needed
     * @param  Option<string>  $unit
     * @param  Option<array{int, int}>  $range  the lowest and highest number it takes
     * @param  Option<string>  $notBelow  the key of the setting whose number it may not go below
     * @param  Option<string>  $notAbove  the key of the setting whose number it may not go above
     * @param  list<class-string>  $reloadSignals  the event groups that change the values it can be given
     */
    public function __construct(
        public string $key,
        public string $label,
        public string $description,
        public SettingGroup $group,
        public SettingType $type,
        public string|int|bool|array $default,
        public bool $isForUsers = false,
        public Closure $choices = static function (): array {
            return [];
        },
        public Option $unit = new None(),
        public Option $range = new None(),
        public Option $notBelow = new None(),
        public Option $notAbove = new None(),
        public array $reloadSignals = [],
    ) {}

    /**
     * A setting of a domain that holds a whole number in the unit, such as minutes.
     */
    public static function number(
        string $key,
        string $label,
        string $description,
        int $default,
        string $unit,
    ): self {
        return new self(
            $key,
            $label,
            $description,
            SettingGroup::Domain,
            SettingType::Number,
            $default,
            unit: new Some($unit),
        );
    }

    /**
     * A setting that holds text, such as a name.
     *
     * @param  string  $key
     * @param  string  $label
     * @param  string  $description
     * @param  SettingGroup  $group
     * @param  string  $default
     * @param  Option<string>  $unit
     * @return self
     */
    public static function text(
        string $key,
        string $label,
        string $description,
        SettingGroup $group,
        string $default,
        Option $unit = new None(),
    ): self {
        return new self(
            $key,
            $label,
            $description,
            $group,
            SettingType::Text,
            $default,
            unit: $unit,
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
     * A setting a user switches on or off; off until then, unless it is on by default.
     */
    public static function switch(
        string $key,
        string $label,
        string $description,
        SettingGroup $group,
        bool $isOnByDefault = false,
    ): self {
        return new self(
            $key,
            $label,
            $description,
            $group,
            SettingType::Switch,
            default: $isOnByDefault,
            isForUsers: true,
        );
    }

    /**
     * The default of a setting that holds a number; none for any other.
     *
     * @return Option<int>
     */
    public function defaultNumber(): Option
    {
        if (is_int($this->default)) {
            return new Some($this->default);
        }

        return new None();
    }

    /**
     * Whether a number stands within the range of a setting that has one.
     *
     * @param  string|int|bool|list<int>  $value
     * @return bool
     */
    private function isInRange(string|int|bool|array $value): bool
    {
        return $this->range
            ->map(static fn (array $range): bool => $value >= $range[0] && $value <= $range[1])
            ->getOrElse(true);
    }

    /**
     * The values the setting can be given now; none for a setting that is typed or switched.
     *
     * @return list<SettingChoiceData>
     */
    public function currentChoices(): array
    {
        return ($this->choices)();
    }

    /**
     * Whether the value is of the setting's type and, for a choice, one of its values.
     *
     * @param  string|int|bool|list<int>  $value
     * @return bool
     */
    public function accepts(string|int|bool|array $value): bool
    {
        if ($this->type->isNot(SettingType::Choice)) {
            return $this->type->accepts($value) && $this->isInRange($value);
        }

        return array_any(
            $this->currentChoices(),
            static fn (SettingChoiceData $choice): bool => $choice->value === $value,
        );
    }

    /**
     * The default as the user reads it, such as 15 minutes, 50, 80, 90 % full or off.
     */
    public function defaultText(): string
    {
        $value = $this->defaultValueText();

        return $this->unit->map(static fn (string $unit): string => "{$value} {$unit}")->getOrElse($value);
    }

    /**
     * The choice that is the default; none for a setting without choices.
     *
     * @return Option<SettingChoiceData>
     */
    private function defaultChoice(): Option
    {
        $choice = array_find(
            $this->currentChoices(),
            fn (SettingChoiceData $choice): bool => $choice->value === $this->default,
        );

        return Option::fromValue($choice);
    }

    /**
     * The default value as text: the name of a choice, on or off for a switch, the items of a list with commas between them.
     */
    private function defaultValueText(): string
    {
        foreach ($this->defaultChoice() as $choice) {
            return $choice->label;
        }

        return match (true) {
            $this->default === true => __('core.engine.settings.declaration.on'),
            $this->default === false => __('core.engine.settings.declaration.off'),
            is_array($this->default) => implode(', ', $this->default),
            default => (string) $this->default,
        };
    }
}
