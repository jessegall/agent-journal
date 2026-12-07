<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Requests\Scripts;

use App\Http\Requests\DataFormRequest;
use Domain\Scripts\Dtos\ScriptTemplateLoad;
use Illuminate\Container\Attributes\Scoped;

/**
 * @extends DataFormRequest<ScriptTemplateLoad>
 */
#[Scoped]
final class LoadScriptTemplateRequest extends DataFormRequest
{
    protected function dataClass(): string
    {
        return ScriptTemplateLoad::class;
    }
}
