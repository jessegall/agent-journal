<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Requests;

use App\Deprecated\Http\Requests\DataFormRequest;
use Domain\Profiles\Dtos\SaveProfileSettingsInput;
use Illuminate\Container\Attributes\Scoped;

/**
 * @extends DataFormRequest<SaveProfileSettingsInput>
 *
 * @deprecated
 */
#[Scoped]
final class SaveProfileSettingsRequest extends DataFormRequest
{
    protected function dataClass(): string
    {
        return SaveProfileSettingsInput::class;
    }
}
