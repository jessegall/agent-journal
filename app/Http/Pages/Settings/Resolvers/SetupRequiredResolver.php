<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings\Resolvers;

use App\Http\Pages\Resolver;
use App\Records\Models\SettingsRecord;

/**
 * @extends Resolver<bool>
 */
final class SetupRequiredResolver extends Resolver
{
    public function resolve(): bool
    {
        return ! SettingsRecord::isStorageReady();
    }
}
