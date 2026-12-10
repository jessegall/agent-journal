<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Requests\Scripts;

use App\Deprecated\Http\Requests\DataFormRequest;
use Domain\Profiles\Dtos\SaveScriptRevisionInput;
use Illuminate\Container\Attributes\Scoped;

/**
 * @extends DataFormRequest<SaveScriptRevisionInput>
 *
 * @deprecated
 */
#[Scoped]
final class SaveScriptRevisionRequest extends DataFormRequest
{
    protected function dataClass(): string
    {
        return SaveScriptRevisionInput::class;
    }
}
