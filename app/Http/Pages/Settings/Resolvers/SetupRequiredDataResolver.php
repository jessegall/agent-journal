<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings\Resolvers;

use App\Http\Pages\PageDataResolver;
use App\Resolvers\Records\SettingsRecordResolver;
use Illuminate\Container\Attributes\Scoped;

/**
 * @extends PageDataResolver<bool>
 */
#[Scoped]
final class SetupRequiredDataResolver extends PageDataResolver
{
    protected function resolveValue(): bool
    {
        return ! SettingsRecordResolver::isStorageReady()->resolve();
    }
}
