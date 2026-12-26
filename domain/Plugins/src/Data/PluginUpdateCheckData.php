<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Data\PageActionData;
use Carbon\CarbonImmutable;
use Domain\Plugins\Commands\CheckPluginUpdate\CheckPluginUpdateCommand;
use Domain\Plugins\Enums\PluginUpdateStatus;
use Domain\Plugins\Models\Plugin;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The update action and latest check status of a plugin.
 */
#[TypeScript]
final class PluginUpdateCheckData extends JournalData
{
    /**
     * @param  PageActionData  $action
     * @param  bool  $isChecking
     * @param  bool  $isReady
     * @param  Option<string>  $label
     * @param  Option<CarbonImmutable>  $checkedAt
     */
    public function __construct(
        public readonly PageActionData $action,
        public readonly bool $isChecking,
        public readonly bool $isReady,
        public readonly Option $label,
        #[LiteralTypeScriptType('string | null')]
        public readonly Option $checkedAt,
    ) {}

    /**
     * The controls and result for a plugin with an updatable source, if it has one.
     *
     * @param  Plugin  $plugin
     * @return Option<self>
     */
    public static function forPlugin(Plugin $plugin): Option
    {
        return $plugin->updateSource()->map(static fn (): self => self::read($plugin));
    }

    /**
     * The same action for the page and the row's menu.
     */
    private static function read(Plugin $plugin): self
    {
        $status = $plugin->updateStatus();

        $checking = $status->filter(
            static fn (PluginUpdateStatus $state): bool => $state->is(PluginUpdateStatus::Checking),
        );

        $checkingLabel = __('plugins.updates.checking');
        $buttonLabel = $checking->isDefined() ? $checkingLabel : __('plugins.updates.check');
        $action = PageActionData::ofCommand($buttonLabel, CheckPluginUpdateCommand::class, $plugin->id);

        if ($checking->isDefined()) {
            $action = $action->withDisabledReason($checkingLabel);
        }

        $label = $status->flatMap(self::resultLabel(...));
        $time = $plugin->updateCheckedAt()->filter(static fn (): bool => $label->isDefined());

        $isReady = $status->filter(
            static fn (PluginUpdateStatus $state): bool => $state->is(PluginUpdateStatus::Ready),
        );

        return new self($action, $checking->isDefined(), $isReady->isDefined(), $label, $time);
    }

    /**
     * The short result shown beside the action after the check.
     *
     * @param  PluginUpdateStatus  $status
     * @return Option<string>
     */
    private static function resultLabel(PluginUpdateStatus $status): Option
    {
        return match ($status) {
            PluginUpdateStatus::UpToDate => new Some(__('core.pages.settings.version.up_to_date')),
            PluginUpdateStatus::Unreachable => new Some(__('plugins.updates.unreachable')),
            PluginUpdateStatus::Refused => new Some(__('plugins.updates.refused')),
            PluginUpdateStatus::Checking, PluginUpdateStatus::Ready => new None(),
        };
    }
}
