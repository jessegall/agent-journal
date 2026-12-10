<?php

declare(strict_types=1);

namespace App\Installation\Listeners;

use App\Bus\Contracts\Events\Listener;
use App\Installation\ComposeBudget;
use App\Settings\CoreSettingCatalogue;
use App\Settings\Enums\SettingTarget;
use App\Settings\Events\SettingsChanged;
use App\Settings\ResourceLimitCatalogue;
use App\Settings\Setting\SettingRegistry;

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
