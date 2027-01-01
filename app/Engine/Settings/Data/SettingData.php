<?php

declare(strict_types=1);

namespace App\Engine\Settings\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Engine\Settings\Enums\SettingGroup;
use App\Engine\Settings\Enums\SettingType;
use App\Engine\Settings\SettingDeclaration;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A setting as it is sent out: its declaration with what it does, its group, its unit and its default in words, its
 * value, whether a user changed it and the label of its reset.
 */
#[TypeScript]
final class SettingData extends JournalData
{
    /**
     * What the button that puts the setting back to its default says, such as Reset to 10 minutes.
     */
    #[Computed]
    public string $resetLabel {
        get => __('core.engine.settings.data.reset_label', ['default' => $this->defaultText]);
    }

    /**
     * @param  string  $key
     * @param  string  $label
     * @param  string  $description
     * @param  SettingGroup  $group
     * @param  SettingType  $type
     * @param  string|int|bool|list<int>  $value
     * @param  string|int|bool|list<int>  $default
     * @param  string  $defaultText
     * @param  Option<string>  $unit
     * @param  bool  $isChanged
     * @param  list<SettingChoiceData>  $choices
     */
    public function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly string $description,
        public readonly SettingGroup $group,
        public readonly SettingType $type,
        public readonly string|int|bool|array $value,
        public readonly string|int|bool|array $default,
        public readonly string $defaultText,
        public readonly Option $unit,
        public readonly bool $isChanged,
        #[DataCollectionOf(SettingChoiceData::class)]
        public readonly array $choices,
    ) {}

    /**
     * The declared setting with the value it holds now.
     *
     * @param  SettingDeclaration  $declaration
     * @param  string|int|bool|list<int>  $value
     * @param  bool  $isChanged
     * @return self
     */
    public static function ofDeclaration(
        SettingDeclaration $declaration,
        string|int|bool|array $value,
        bool $isChanged,
    ): self {
        return new self(
            $declaration->key,
            $declaration->label,
            $declaration->description,
            $declaration->group,
            $declaration->type,
            $value,
            $declaration->default,
            $declaration->defaultText(),
            $declaration->unit,
            $isChanged,
            $declaration->currentChoices(),
        );
    }

    /**
     * The same setting with another line below its name.
     */
    public function withDescription(string $description): self
    {
        return clone ($this, ['description' => $description]);
    }
}
