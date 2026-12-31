<?php

declare(strict_types=1);

namespace Domain\Plugins\Triggers;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\States\Attributes\StaleAfter;
use App\Engine\States\Data\ToolRuleData;
use App\Engine\States\Enums\HookType;
use App\Engine\Triggers\Attributes\TriggeredOn;
use App\Engine\Triggers\Contracts\BeforeTool;
use App\Engine\Triggers\Contracts\TargetedTrigger;
use App\Engine\Triggers\Data\TriggerChipData;
use App\Engine\Triggers\Data\TriggerConditionData;
use App\Engine\Triggers\Dto\TriggerTarget;
use App\Enums\Icon;
use Domain\Plugins\Data\BeforePluginConditionData;
use Domain\Plugins\Dto\PluginTarget;
use Domain\Plugins\Dto\PluginToolDescription;
use Domain\Plugins\Events\PluginDeleted;
use Domain\Plugins\Events\PluginReleaseRevoked;
use Domain\Plugins\Events\ProjectPluginSwitched;
use Domain\Plugins\Events\ProjectPluginUpdated;
use Override;

/**
 * A tool of a plugin is about to run.
 */
#[StaleAfter(
    ProjectPluginSwitched::class,
    ProjectPluginUpdated::class,
    PluginReleaseRevoked::class,
    PluginDeleted::class,
)]
#[TriggeredOn(
    BeforePluginConditionData::KEY,
    HookType::ToolRequested,
    'plugins.triggers.before_plugin',
    Icon::Plug,
    BeforePluginConditionData::class,
    'core.triggers.groups.work',
)]
final readonly class BeforePlugin implements BeforeTool, TargetedTrigger
{
    public function __construct(private PluginTargetReader $plugins) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function rules(TriggerConditionData $condition, string $reason): array
    {
        return ToolRuleData::denyJournalTools(
            $this->heldOf($condition)->map(self::namesOf(...))->getOrElse([]),
            $reason,
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function targetOf(TriggerConditionData $condition): Option
    {
        if (! $condition instanceof BeforePluginConditionData) {
            return new None();
        }

        return $this->heldOf($condition)->map(
            static fn (PluginTarget $target): TriggerTarget => self::describe($condition, $target),
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isChoosableBy(Actor $actor, TriggerConditionData $condition): bool
    {
        return $this->targetOf($condition)->isDefined();
    }

    /**
     * The plugin with the tools the condition holds; none when it is on nowhere or no longer has the tool.
     *
     * @param  TriggerConditionData  $condition
     * @return Option<PluginTarget>
     */
    private function heldOf(TriggerConditionData $condition): Option
    {
        $held = $condition instanceof BeforePluginConditionData ? $condition : null;

        return Option::fromValue($held)->flatMap(
            fn (BeforePluginConditionData $chosen): Option => $this->plugins->targetOf($chosen->plugin)
                ->map(static fn (PluginTarget $target): PluginTarget => self::narrowed($target, $chosen->tool))
                ->filter(static fn (PluginTarget $target): bool => $target->tools !== []),
        );
    }

    /**
     * The plugin with the one tool, or all of them.
     *
     * @param  PluginTarget  $target
     * @param  Option<string>  $tool
     * @return PluginTarget
     */
    private static function narrowed(PluginTarget $target, Option $tool = new None()): PluginTarget
    {
        foreach ($tool as $name) {
            $tools = array_values(array_filter(
                $target->tools,
                static fn (PluginToolDescription $declared): bool => $declared->name === $name,
            ));

            return new PluginTarget($target->pluginId, $target->name, $tools);
        }

        return $target;
    }

    /**
     * The names of the tools.
     *
     * @param  PluginTarget  $target
     * @return list<string>
     */
    private static function namesOf(PluginTarget $target): array
    {
        return array_map(static fn (PluginToolDescription $tool): string => $tool->name, $target->tools);
    }

    /**
     * How the condition reads.
     */
    private static function describe(BeforePluginConditionData $condition, PluginTarget $target): TriggerTarget
    {
        $isEvery = $condition->tool->isEmpty();
        $text = $isEvery ? __('plugins.triggers.any_tool') : $target->tools[0]->title;

        $moment = self::whenPrompt($isEvery, $target, $text);

        $chips = $isEvery
            ? [new TriggerChipData($target->name)]
            : [new TriggerChipData($target->name), new TriggerChipData($text)];

        return new TriggerTarget($chips, $moment);
    }

    /**
     * When the condition holds: before every tool of the plugin, or before the one of the title.
     */
    private static function whenPrompt(bool $isEvery, PluginTarget $target, string $text): string
    {
        if ($isEvery) {
            return __('plugins.prompts.before_plugin', ['plugin' => $target->name]);
        }

        return __('plugins.prompts.before_plugin_tool', [
            'plugin' => $target->name,
            'tool' => $text,
        ]);
    }
}
