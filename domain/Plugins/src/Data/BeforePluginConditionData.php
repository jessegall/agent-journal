<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Options\Some;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Texts\OneLine;
use App\Engine\Triggers\Attributes\TriggerInput;
use App\Engine\Triggers\Data\TriggerConditionData;
use App\Engine\Triggers\Enums\TriggerInputType;
use Domain\Plugins\Triggers\PluginChoices;
use Domain\Plugins\Triggers\PluginToolChoices;
use Override;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Regex;
use Spatie\LaravelData\Attributes\Validation\Required;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * The plugin whose tools are held back, all of them or one.
 */
final class BeforePluginConditionData extends TriggerConditionData
{
    public const string KEY = 'plugin.before';

    /**
     * @param  string  $plugin  the id of the plugin
     * @param  Option<string>  $tool  the name of one tool; none for every tool
     */
    public function __construct(
        #[Required, Ulid]
        #[TriggerInput(
            'plugins.triggers.fields.plugin',
            TriggerInputType::Choice,
            choices: new Some(PluginChoices::class),
            about: new Some('plugins.triggers.about.plugin'),
            isRecord: true,
        )]
        public readonly string $plugin,
        #[Max(160), Regex(OneLine::PATTERN)]
        #[TriggerInput(
            'plugins.triggers.fields.tool',
            TriggerInputType::Choice,
            choices: new Some(PluginToolChoices::class),
            dependsOn: new Some('plugin'),
            about: new Some('plugins.triggers.about.tool'),
            isRecord: true,
        )]
        public readonly Option $tool = new None(),
    ) {
        parent::__construct(self::KEY);
    }

    /**
     * {@inheritDoc}
     *
     * @return Option<string>
     */
    #[Override]
    public function summary(): Option
    {
        return $this->tool;
    }
}
