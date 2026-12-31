<?php

declare(strict_types=1);

namespace Domain\Plugins\Triggers;

use App\Engine\Triggers\Contracts\TriggerChoices;
use App\Engine\Triggers\Data\TriggerChoiceData;
use Domain\Plugins\Dto\PluginTarget;
use Override;

/**
 * The plugins that are on.
 */
final readonly class PluginChoices implements TriggerChoices
{
    public function __construct(private PluginTargetReader $plugins) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function choices(): array
    {
        return array_map(
            static fn (PluginTarget $target): TriggerChoiceData => new TriggerChoiceData($target->name, [
                $target->pluginId,
            ]),
            $this->plugins->all(),
        );
    }
}
