<?php

declare(strict_types=1);

namespace Domain\Plugins\Triggers;

use App\Engine\Options\Some;
use App\Engine\Triggers\Contracts\TriggerChoices;
use App\Engine\Triggers\Data\TriggerChoiceData;
use Domain\Plugins\Dto\PluginTarget;
use Domain\Plugins\Dto\PluginToolDescription;
use Override;

/**
 * Every tool, or one of them, of each plugin that is on.
 */
final readonly class PluginToolChoices implements TriggerChoices
{
    public function __construct(private PluginTargetReader $plugins) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function choices(): array
    {
        $each = array_merge(...array_map(self::choicesOf(...), $this->plugins->all()));

        return [new TriggerChoiceData(__('plugins.triggers.any_tool'), []), ...$each];
    }

    /**
     * The tools of one plugin.
     *
     * @param  PluginTarget  $target
     * @return list<TriggerChoiceData>
     */
    private static function choicesOf(PluginTarget $target): array
    {
        return array_map(
            static fn (PluginToolDescription $tool): TriggerChoiceData => new TriggerChoiceData(
                $tool->title,
                [$tool->name],
                new Some($target->pluginId),
            ),
            $target->tools,
        );
    }
}
