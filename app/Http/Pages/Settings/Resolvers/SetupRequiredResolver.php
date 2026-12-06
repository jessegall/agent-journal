<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings\Resolvers;

use App\Http\Pages\PageDataResolver;
use App\Records\Models\SettingsRecord;
use Illuminate\Container\Attributes\Scoped;

/**
 * @extends PageDataResolver<bool>
 */
#[Scoped]
final class SetupRequiredResolver extends PageDataResolver
{
    protected function resolveValue(): bool
    {
        return ! SettingsRecord::isStorageReady();
    }
}
