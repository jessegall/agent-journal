<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Settings\Resolvers;

use App\Deprecated\Http\Pages\PageDataResolver;
use App\Deprecated\Records\Models\SettingsRecord;
use Illuminate\Container\Attributes\Scoped;

/**
 * @extends PageDataResolver<bool>
 */
#[Scoped]
final class SetupRequiredDataResolver extends PageDataResolver
{
    protected function resolveValue(): bool
    {
        return ! new SettingsRecord()->hasStorage();
    }
}
