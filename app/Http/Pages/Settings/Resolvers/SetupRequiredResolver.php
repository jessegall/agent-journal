<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings\Resolvers;

use App\Http\Pages\Resolver;
use App\Records\Models\SettingsRecord;
use Illuminate\Container\Attributes\Scoped;

/**
 * @extends Resolver<bool>
 */
#[Scoped]
final class SetupRequiredResolver extends Resolver
{
    protected function resolveValue(): bool
    {
        return ! SettingsRecord::isStorageReady();
    }
}
