<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Requests;

use App\Deprecated\Http\Requests\DataFormRequest;
use Domain\Profiles\Dtos\ProfileSettingsVersion;
use Illuminate\Container\Attributes\Scoped;

/**
 * @extends DataFormRequest<ProfileSettingsVersion>
 *
 * @deprecated
 */
#[Scoped]
final class ApplyProfileSettingsRequest extends DataFormRequest
{
    protected function dataClass(): string
    {
        return ProfileSettingsVersion::class;
    }
}
