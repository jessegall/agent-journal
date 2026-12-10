<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Requests\Scripts;

use App\Deprecated\Http\Requests\DataFormRequest;
use Domain\Scripts\Dtos\ScriptTemplateInput;
use Illuminate\Container\Attributes\Scoped;

/**
 * @extends DataFormRequest<ScriptTemplateInput>
 *
 * @deprecated
 */
#[Scoped]
final class SaveScriptTemplateRequest extends DataFormRequest
{
    protected function dataClass(): string
    {
        return ScriptTemplateInput::class;
    }
}
