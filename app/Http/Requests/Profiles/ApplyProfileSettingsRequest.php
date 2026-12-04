<?php

declare(strict_types=1);

namespace App\Http\Requests\Profiles;

use App\Http\Requests\DataFormRequest;
use App\Profiles\Dtos\ProfileSettingsVersion;

/**
 * @extends DataFormRequest<ProfileSettingsVersion>
 */
final class ApplyProfileSettingsRequest extends DataFormRequest
{
    protected function dataClass(): string
    {
        return ProfileSettingsVersion::class;
    }
}
