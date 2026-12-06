<?php

declare(strict_types=1);

namespace App\Http\Requests\Profiles;

use App\Http\Requests\DataFormRequest;
use App\Profiles\Dtos\SaveProfileSettingsInput;
use Illuminate\Container\Attributes\Scoped;

/**
 * @extends DataFormRequest<SaveProfileSettingsInput>
 */
#[Scoped]
final class SaveProfileSettingsRequest extends DataFormRequest
{
    protected function dataClass(): string
    {
        return SaveProfileSettingsInput::class;
    }
}
