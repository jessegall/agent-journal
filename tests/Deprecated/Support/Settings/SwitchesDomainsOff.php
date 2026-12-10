<?php

declare(strict_types=1);

namespace Tests\Deprecated\Support\Settings;

use App\Deprecated\Records\Models\SettingsRecord;
use App\Deprecated\Settings\Storage\EncodedEntry;
use App\Deprecated\Settings\Storage\EncodedValue;
use PhpOption\Option;

/**
 * Switches a domain off in Core's shared settings and forgets the scoped instances that read the old switch.
 */
trait SwitchesDomainsOff
{
    private function switchDomainOff(string $domainKey): void
    {
        $existing = Option::fromValue(SettingsRecord::query()->ownedBy('Core')->first());
        $record = $existing->getOrCall(fn (): SettingsRecord => SettingsRecord::create('Core'));
        $switch = new EncodedEntry("domain_{$domainKey}", EncodedValue::of(false));
        $record->revise($record->document->withToggle($switch));
        $this->app->forgetScopedInstances();
    }
}
