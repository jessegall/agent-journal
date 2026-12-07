<?php

declare(strict_types=1);

namespace Tests\Support\Settings;

use App\Records\Models\SettingsRecord;
use App\Resolvers\Records\SettingsRecordResolver;
use App\Settings\Storage\EncodedEntry;
use App\Settings\Storage\EncodedValue;

/**
 * Switches a domain off in Core's shared settings and forgets the scoped instances that read the old switch.
 */
trait SwitchesDomainsOff
{
    private function switchDomainOff(string $domainKey): void
    {
        $existing = SettingsRecordResolver::sharedRuntimeForOwner('Core')->optional()->resolve();
        $record = $existing->getOrCall(fn (): SettingsRecord => SettingsRecord::create('Core'));
        $switch = new EncodedEntry("domain_{$domainKey}", EncodedValue::of(false));
        $record->revise($record->document->withToggle($switch));
        $this->app->forgetScopedInstances();
    }
}
