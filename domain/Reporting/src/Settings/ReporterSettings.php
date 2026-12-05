<?php

declare(strict_types=1);

namespace Domain\Reporting\Settings;

use App\Settings\Contracts\SettingsDefinition;
use App\Settings\Declarations\ChoiceSetting;
use App\Settings\Declarations\IntegerSetting;
use App\Settings\Declarations\StringSetting;
use App\Settings\Declarations\ToggleGroup;
use App\Settings\Dtos\Choice;

/**
 * Whether the reporter runs, how often, on which provider and with which model on each.
 */
final class ReporterSettings implements SettingsDefinition
{
    /**
     * The providers the reporter can run on, by key, with the name the owner knows each by.
     */
    public const array PROVIDERS = [
        'claude' => 'Claude Code',
        'codex' => 'Codex',
    ];

    /**
     * The model the reporter starts on at each provider until the owner chooses another.
     */
    public const array PREFERRED_MODELS = [
        'claude' => 'sonnet',
        'codex' => 'gpt-6.1-terra',
    ];

    public const string PREFERRED_PROVIDER = 'claude';

    public readonly IntegerSetting $intervalHours;

    /**
     * @var ChoiceSetting<string>
     */
    public readonly ChoiceSetting $provider;

    /**
     * @var array<string, StringSetting>
     */
    public readonly array $modelByProvider;

    public readonly ToggleGroup $reporter;

    public function __construct()
    {
        $this->intervalHours = IntegerSetting::make(
            'interval_hours',
            'Every how many hours',
            4,
            minimum: 1,
            maximum: 24,
            description: 'How long the reporter waits after one report before it reads what changed again.',
        );

        $providers = array_map(Choice::make(...), array_keys(self::PROVIDERS), self::PROVIDERS);
        $this->provider = ChoiceSetting::make('provider', 'Provider', self::PREFERRED_PROVIDER, $providers);
        $models = [];

        foreach (self::PROVIDERS as $key => $label) {
            $models[$key] = StringSetting::make(
                key: "model_{$key}",
                label: "Model on {$label}",
                default: self::PREFERRED_MODELS[$key],
                minimumLength: 1,
                maximumLength: 128,
            );
        }

        $this->modelByProvider = $models;

        $this->reporter = ToggleGroup::make(
            'reporter',
            'Update reports',
            true,
            [$this->intervalHours, $this->provider, ...array_values($models)],
            'An agent reads what changed in the journal and files an update report, which Home shows when it is ready.',
        );
    }

    public function groups(): array
    {
        return [$this->reporter];
    }
}
