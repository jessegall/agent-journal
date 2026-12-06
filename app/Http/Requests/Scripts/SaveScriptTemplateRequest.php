<?php

declare(strict_types=1);

namespace App\Http\Requests\Scripts;

use App\Http\Requests\DataFormRequest;
use App\Scripts\Dtos\ScriptTemplateInput;
use Illuminate\Container\Attributes\Scoped;

/**
 * @extends DataFormRequest<ScriptTemplateInput>
 */
#[Scoped]
final class SaveScriptTemplateRequest extends DataFormRequest
{
    protected function dataClass(): string
    {
        return ScriptTemplateInput::class;
    }
}
