<?php

declare(strict_types=1);

namespace App\Http\Requests\Profiles;

use App\Http\Requests\DataFormRequest;
use App\Profiles\Dtos\ProfileSettingsVersion;
use Illuminate\Container\Attributes\Scoped;

/**
 * @extends DataFormRequest<ProfileSettingsVersion>
 */
#[Scoped]
final class ApplyProfileSettingsRequest extends DataFormRequest
{
    protected function dataClass(): string
    {
        return ProfileSettingsVersion::class;
    }
}
