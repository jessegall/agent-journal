<?php

declare(strict_types=1);

namespace App\Deprecated\Installation\Listeners;

use App\Deprecated\Bus\Contracts\Events\Listener;
use App\Deprecated\Installation\ComposeBudget;
use App\Deprecated\Settings\CoreSettingCatalogue;
use App\Deprecated\Settings\Enums\SettingTarget;
use App\Deprecated\Settings\Events\SettingsChanged;
use App\Deprecated\Settings\ResourceLimitCatalogue;
use App\Deprecated\Settings\Setting\SettingRegistry;

/**
 * @deprecated
 */
final readonly class WriteComposeBudget implements Listener
{
    public function __construct(private ComposeBudget $limits, private CoreSettingCatalogue $catalogue) {}

    public function handle(SettingsChanged $change): void
    {
        if ($change->owner !== SettingRegistry::CORE) {
            return;
        }

        $changesLimits = match ($change->target) {
            SettingTarget::Setting => $this->catalogue->resources->isJournalLimit($change->key),
            SettingTarget::Group => $change->key === ResourceLimitCatalogue::GROUP,
        };

        if ($changesLimits) {
            $this->limits->write();
        }
    }
}
