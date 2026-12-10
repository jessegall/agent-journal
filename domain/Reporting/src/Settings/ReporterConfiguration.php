<?php

declare(strict_types=1);

namespace Domain\Reporting\Settings;

use App\Settings\Contracts\SettingsDefinition;
use App\Settings\Declarations\ChoiceSetting;
use App\Settings\Declarations\StringSetting;
use App\Settings\Declarations\ToggleGroup;
use App\Settings\Dtos\Choice;

/**
 * Whether the reporter runs, how often, on which provider and with which model on each.
 *
 * @deprecated
 */
final class ReporterConfiguration implements SettingsDefinition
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

    /**
     * How often the owner can have a report, by the hours between two reports.
     */
    public const array INTERVALS = [
        1 => 'Every hour',
        2 => 'Every 2 hours',
        4 => 'Every 4 hours',
        12 => 'Twice a day',
        24 => 'Every day',
    ];

    public const int PREFERRED_INTERVAL = 4;

    /**
     * @var ChoiceSetting<int>
     */
    public readonly ChoiceSetting $intervalHours;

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
        $intervals = self::choicesFor(self::INTERVALS);

        $this->intervalHours = ChoiceSetting::make(
            'interval_hours',
            'How often',
            self::PREFERRED_INTERVAL,
            $intervals,
            'How long the reporter waits after one report before it reads what changed again.',
        );

        $providers = self::choicesFor(self::PROVIDERS);
        $this->provider = ChoiceSetting::make('provider', 'Provider', self::PREFERRED_PROVIDER, $providers);
        $models = self::modelsByProvider();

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

    /**
     * @template TKey of int|string
     *
     * @param  array<TKey, string>  $labels
     * @return list<Choice<TKey>>
     */
    private static function choicesFor(array $labels): array
    {
        $keys = array_keys($labels);

        return array_map(Choice::make(...), $keys, $labels);
    }

    /** @return array<string, StringSetting> */
    private static function modelsByProvider(): array
    {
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

        return $models;
    }
}
