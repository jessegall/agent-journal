<?php

declare(strict_types=1);

namespace App\Http\Requests\Scripts;

use App\Http\Requests\DataFormRequest;
use App\Profiles\Dtos\SaveScriptRevisionInput;

/**
 * @extends DataFormRequest<SaveScriptRevisionInput>
 */
final class SaveScriptRevisionRequest extends DataFormRequest
{
    protected function dataClass(): string
    {
        return SaveScriptRevisionInput::class;
    }
}
