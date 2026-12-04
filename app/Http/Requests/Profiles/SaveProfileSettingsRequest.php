<?php

declare(strict_types=1);

namespace App\Http\Requests\Profiles;

use App\Http\Requests\DataFormRequest;
use App\Profiles\Dtos\SaveProfileSettingsInput;

/**
 * @extends DataFormRequest<SaveProfileSettingsInput>
 */
final class SaveProfileSettingsRequest extends DataFormRequest
{
    protected function dataClass(): string
    {
        return SaveProfileSettingsInput::class;
    }
}
