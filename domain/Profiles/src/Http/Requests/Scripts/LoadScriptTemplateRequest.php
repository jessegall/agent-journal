<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Requests\Scripts;

use App\Deprecated\Http\Requests\DataFormRequest;
use Domain\Scripts\Dtos\ScriptTemplateLoad;
use Illuminate\Container\Attributes\Scoped;

/**
 * @extends DataFormRequest<ScriptTemplateLoad>
 *
 * @deprecated
 */
#[Scoped]
final class LoadScriptTemplateRequest extends DataFormRequest
{
    protected function dataClass(): string
    {
        return ScriptTemplateLoad::class;
    }
}
